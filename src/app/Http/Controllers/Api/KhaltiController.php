<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\KhaltiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KhaltiController extends Controller
{
    public function __construct(private KhaltiService $khalti) {}

    // ──────────────────────────────────────────────────────────────────────────
    // POST /api/khalti/initiate
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Create a pending sale, call Khalti's initiate API, and return the
     * payment URL the frontend should redirect/QR-code the customer to.
     *
     * Flow:
     *   1. Validate items + check stock
     *   2. Call Khalti initiate API (amount in paisa = NPR × 100)
     *   3. Create Sale with payment_method='khalti', payment_status='pending'
     *   4. Store the returned pidx on the sale for later lookup
     *   5. Return { sale_id, payment_url } to the frontend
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

            // Validate stock before touching anything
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

            // Khalti expects amount in paisa (1 NPR = 100 paisa)
            $amountPaisa = (int) round($totalAmount * 100);

            $khaltiResult = $this->khalti->initiate([
                'return_url'          => env('FRONTEND_URL', 'http://localhost:3000') . '/payment/khalti/return',
                'website_url'         => env('FRONTEND_URL', 'http://localhost:3000'),
                'amount'              => $amountPaisa,
                'purchase_order_id'   => $invoiceNumber,
                'purchase_order_name' => 'Payment for ' . $invoiceNumber,
                'customer_info'       => [
                    'name' => $request->customer_name ?? 'Walk-in Customer',
                ],
            ]);

            if (isset($khaltiResult['error_key']) || !isset($khaltiResult['pidx'])) {
                $detail = $khaltiResult['detail'] ?? 'Khalti payment initiation failed';
                throw ValidationException::withMessages(['payment' => [$detail]]);
            }

            $sale = Sale::create([
                'invoice_number'  => $invoiceNumber,
                'sale_date'       => $request->sale_date,
                'subtotal'        => $subtotal,
                'discount_amount' => $discountAmount,
                'vat_rate'        => $vatRate,
                'vat_amount'      => $vatAmount,
                'total_amount'    => $totalAmount,
                'payment_method'  => 'khalti',
                'payment_status'  => 'pending',
                'khalti_pidx'     => $khaltiResult['pidx'],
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

            return ['sale' => $sale, 'payment_url' => $khaltiResult['payment_url']];
        });

        return response()->json([
            'sale_id'     => $result['sale']->id,
            'payment_url' => $result['payment_url'],
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // POST /api/khalti/verify
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Called after Khalti redirects to our return_url.
     * Looks up the transaction by pidx, confirms with Khalti, marks sale paid.
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate(['pidx' => 'required|string']);

        $sale = Sale::where('khalti_pidx', $request->pidx)->firstOrFail();

        if ($sale->payment_status === 'paid') {
            return response()->json(['message' => 'Payment already verified', 'sale' => $sale->load('items')]);
        }

        $result    = $this->khalti->lookup($request->pidx);
        $newStatus = ($result['status'] ?? '') === 'Completed' ? 'paid' : 'failed';
        $sale->update(['payment_status' => $newStatus]);

        return response()->json(
            $newStatus === 'paid'
                ? ['message' => 'Payment verified successfully', 'sale' => $sale->load('items')]
                : ['message' => 'Payment was not completed', 'status' => $result['status'] ?? 'unknown'],
            $newStatus === 'paid' ? 200 : 422
        );
    }

    // ──────────────────────────────────────────────────────────────────────────
    // GET /api/khalti/status/{sale}
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Polled by the QR modal every 3 seconds.
     * Checks Khalti's lookup API and marks the sale paid if complete.
     */
    public function status(Sale $sale): JsonResponse
    {
        if (!$sale->khalti_pidx) {
            return response()->json(['status' => $sale->payment_status ?? 'pending']);
        }

        if ($sale->payment_status !== 'paid') {
            $result = $this->khalti->lookup($sale->khalti_pidx);
            if (($result['status'] ?? '') === 'Completed') {
                $sale->update(['payment_status' => 'paid']);
            }
        }

        return response()->json(
            $sale->payment_status === 'paid'
                ? ['status' => 'paid', 'sale' => $sale->load('items')]
                : ['status' => $sale->payment_status ?? 'pending']
        );
    }
}
