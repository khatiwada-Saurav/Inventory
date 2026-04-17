<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\FonepayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FonepayController extends Controller
{
    public function __construct(private FonepayService $fonepay) {}

    // ──────────────────────────────────────────────────────────────────────────
    // POST /api/fonepay/initiate
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Create a pending sale, build the Fonepay redirect URL, and return it.
     *
     * Flow:
     *   1. Validate items + check stock
     *   2. Generate a unique PRN (used as Fonepay's product reference)
     *   3. Create Sale with payment_method='fonepay', payment_status='pending'
     *   4. Build Fonepay payment URL (HMAC-SHA512, no external API call)
     *   5. Return { sale_id, payment_url } — frontend shows QR of payment_url
     */
    public function initiate(Request $request): JsonResponse
    {
        $request->validate([
            'sale_date'          => 'required|date',
            'discount_amount'    => 'nullable|numeric|min:0',
            'apply_vat'          => 'nullable|boolean',
            'customer_name'      => 'nullable|string|max:255',
            'notes'              => 'nullable|string',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => ['required', Rule::exists(Product::class, 'id')],
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $result = DB::connection('tenant')->transaction(function () use ($request) {
            $settings = Setting::first();

            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock for '{$product->name}'. Available: {$product->stock_quantity}"],
                    ]);
                }
            }

            $subtotal       = collect($request->items)->sum(fn ($i) => $i['quantity'] * $i['unit_price']);
            $discountAmount = $request->discount_amount ?? 0;
            $afterDiscount  = $subtotal - $discountAmount;

            $vatRate   = 0;
            $vatAmount = 0;
            if ($request->boolean('apply_vat') && $settings) {
                $vatRate   = $settings->default_vat_rate;
                $vatAmount = round($afterDiscount * ($vatRate / 100), 2);
            }

            $totalAmount   = $afterDiscount + $vatAmount;
            $prefix        = $settings ? $settings->invoice_prefix : 'INV';
            $invoiceNumber = $prefix . '-' . date('Y') . '-' . str_pad(Sale::count() + 1, 5, '0', STR_PAD_LEFT);

            // PRN: 3-25 chars, unique per transaction
            $prn = strtoupper(Str::random(12));

            $sale = Sale::create([
                'invoice_number'  => $invoiceNumber,
                'sale_date'       => $request->sale_date,
                'subtotal'        => $subtotal,
                'discount_amount' => $discountAmount,
                'vat_rate'        => $vatRate,
                'vat_amount'      => $vatAmount,
                'total_amount'    => $totalAmount,
                'payment_method'  => 'fonepay',
                'payment_status'  => 'pending',
                'fonepay_prn'     => $prn,
                'customer_name'   => $request->customer_name,
                'notes'           => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);

                $sale->items()->create([
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'quantity'     => $item['quantity'],
                    'unit_price'   => $item['unit_price'],
                    'total_price'  => $item['quantity'] * $item['unit_price'],
                ]);

                $product->decrement('stock_quantity', $item['quantity']);
            }

            $returnUrl  = env('FRONTEND_URL', 'http://localhost:3000') . '/payment/fonepay/return';
            $paymentUrl = $this->fonepay->generatePaymentUrl($prn, $totalAmount, $returnUrl, 'Payment for ' . $invoiceNumber);
            $qrImage    = $this->fonepay->generateDynamicQr($prn, $totalAmount, 'Payment for ' . $invoiceNumber);

            return ['sale' => $sale, 'payment_url' => $paymentUrl, 'qr_image' => $qrImage];
        });

        return response()->json([
            'sale_id'     => $result['sale']->id,
            'payment_url' => $result['payment_url'],
            'qr_image'    => $result['qr_image'], // base64 PNG from Dynamic QR API, null if unavailable
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // POST /api/fonepay/verify
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Called from the frontend return page after Fonepay redirects back.
     * Verifies the HMAC signature and marks the sale as paid.
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'PRN'   => 'required|string',
            'PS'    => 'required|string',
            'RC'    => 'nullable|string',
            'UID'   => 'nullable|string',
            'BC'    => 'nullable|string',
            'P_AMT' => 'required|string',
            'R_AMT' => 'nullable|string',
            'DV'    => 'required|string',
        ]);

        $sale = Sale::where('fonepay_prn', $request->PRN)->firstOrFail();

        if ($sale->payment_status === 'paid') {
            return response()->json(['message' => 'Payment already verified', 'sale' => $sale->load('items')]);
        }

        $valid = $this->fonepay->verifyCallback($request->only(['PRN', 'PS', 'P_AMT', 'DV']));

        if (!$valid) {
            $sale->update(['payment_status' => 'failed']);
            return response()->json(['message' => 'Payment signature verification failed'], 422);
        }

        $sale->update(['payment_status' => 'paid']);

        return response()->json(['message' => 'Payment verified successfully', 'sale' => $sale->load('items')]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // GET /api/fonepay/status/{sale}
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Polled by the QR modal every 3 seconds.
     * Fonepay has no lookup API — status is set by the verify endpoint above.
     */
    public function status(Sale $sale): JsonResponse
    {
        return response()->json(
            $sale->payment_status === 'paid'
                ? ['status' => 'paid', 'sale' => $sale->load('items')]
                : ['status' => $sale->payment_status ?? 'pending']
        );
    }
}
