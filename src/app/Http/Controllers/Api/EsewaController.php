<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\EsewaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EsewaController extends Controller
{
    public function __construct(private EsewaService $esewa) {}

    // ──────────────────────────────────────────────────────────────────────────
    // POST /api/esewa/initiate
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Create a pending sale and return the signed parameters that the browser
     * must POST to eSewa's payment page.
     *
     * Flow:
     *   1. Validate items + stock (same as SaleController::store)
     *   2. Create Sale with payment_method='esewa', payment_status='pending'
     *   3. Generate a transaction UUID + HMAC-SHA256 signature
     *   4. Return {sale_id, payment_url, esewa_params} to the frontend
     *   5. Frontend builds a hidden <form> and submits it to eSewa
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

        $sale = DB::connection('tenant')->transaction(function () use ($request) {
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

            // Generate a UUID that eSewa will echo back in the success response.
            $transactionUuid = $this->esewa->newTransactionUuid();

            $sale = Sale::create([
                'invoice_number'        => $invoiceNumber,
                'sale_date'             => $request->sale_date,
                'subtotal'              => $subtotal,
                'discount_amount'       => $discountAmount,
                'vat_rate'              => $vatRate,
                'vat_amount'            => $vatAmount,
                'total_amount'          => $totalAmount,
                'payment_method'        => 'esewa',
                'payment_status'        => 'pending',
                'esewa_transaction_uuid' => $transactionUuid,
                'customer_name'         => $request->customer_name,
                'notes'                 => $request->notes,
            ]);

            // Reduce stock immediately — restoring on failure would require a
            // separate cancel/timeout flow; simpler to decrement here and only
            // undo if the user explicitly cancels (like the delete-sale route).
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

            return $sale;
        });

        // Build the signed payload for eSewa
        $totalAmountFormatted = number_format($sale->total_amount, 2, '.', '');
        $taxAmount            = number_format($sale->vat_amount, 2, '.', '');
        $amount               = number_format($sale->subtotal - $sale->discount_amount, 2, '.', '');

        $signature = $this->esewa->generateSignature(
            $totalAmountFormatted,
            $sale->esewa_transaction_uuid
        );

        return response()->json([
            'sale_id'     => $sale->id,
            'payment_url' => config('services.esewa.payment_url'),
            'esewa_params' => [
                'amount'                  => $amount,
                'tax_amount'              => $taxAmount,
                'total_amount'            => $totalAmountFormatted,
                'transaction_uuid'        => $sale->esewa_transaction_uuid,
                'product_code'            => config('services.esewa.product_code'),
                'product_service_charge'  => '0',
                'product_delivery_charge' => '0',
                'success_url'             => env('FRONTEND_URL', 'http://localhost:3000') . '/payment/success',
                'failure_url'             => env('FRONTEND_URL', 'http://localhost:3000') . '/payment/failure',
                'signed_field_names'      => 'total_amount,transaction_uuid,product_code',
                'signature'               => $signature,
            ],
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // POST /api/esewa/verify
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Called by the frontend after eSewa redirects to /payment/success.
     *
     * eSewa appends ?data=<Base64-JSON> to the success URL.  The frontend sends
     * that raw `data` string here.  We decode it, verify the HMAC, then confirm
     * with the eSewa status API before marking the sale as paid.
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate(['data' => 'required|string']);

        $earlyResponse = $this->validateEsewaPayload($request->data);
        if ($earlyResponse !== null) {
            return $earlyResponse;
        }

        /** @var array<string,string> $decoded */
        $decoded         = json_decode(base64_decode($request->data), true);
        $transactionUuid = $decoded['transaction_uuid'] ?? '';
        $totalAmount     = $decoded['total_amount']     ?? '';

        $sale = Sale::where('esewa_transaction_uuid', $transactionUuid)->firstOrFail();

        // Confirm with the eSewa status API and update payment_status accordingly
        $esewaStatus = ($this->esewa->checkStatus($transactionUuid, $totalAmount))['status'] ?? 'unknown';
        $newStatus   = $esewaStatus === 'COMPLETE' ? 'paid' : 'failed';
        $sale->update(['payment_status' => $newStatus]);

        return response()->json(
            $newStatus === 'paid'
                ? ['message' => 'Payment verified successfully', 'sale' => $sale->load('items')]
                : ['message' => 'Payment was not completed', 'status' => $esewaStatus],
            $newStatus === 'paid' ? 200 : 422
        );
    }

    // ──────────────────────────────────────────────────────────────────────────
    // GET /api/esewa/status/{sale}
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Called by the frontend QR poller every few seconds.
     * If the sale is already marked paid, returns immediately.
     * Otherwise calls the eSewa status API and marks the sale paid/failed.
     */
    public function status(Sale $sale): JsonResponse
    {
        if (!$sale->esewa_transaction_uuid) {
            return response()->json(['status' => $sale->payment_status ?? 'pending']);
        }

        if ($sale->payment_status !== 'paid') {
            $totalAmount = number_format($sale->total_amount, 2, '.', '');
            $esewaStatus = ($this->esewa->checkStatus($sale->esewa_transaction_uuid, $totalAmount))['status'] ?? 'unknown';
            if ($esewaStatus === 'COMPLETE') {
                $sale->update(['payment_status' => 'paid']); // update() fills the model's attributes
            }
        }

        return response()->json(
            $sale->payment_status === 'paid'
                ? ['status' => 'paid', 'sale' => $sale->load('items')]
                : ['status' => $sale->payment_status ?? 'pending']
        );
    }

    /**
     * Decode and validate the Base64 eSewa payload before touching the database.
     * Returns a JSON error response if validation fails, or null to continue.
     */
    private function validateEsewaPayload(string $data): ?JsonResponse
    {
        $decoded = json_decode(base64_decode($data), true);

        // Single 422 guard: reject both malformed JSON and tampered signatures
        if (!is_array($decoded) || !$this->esewa->verifySignature($decoded)) {
            $message = !is_array($decoded) ? 'Invalid payment data' : 'Signature verification failed';
            return response()->json(['message' => $message], 422);
        }

        $sale = Sale::where('esewa_transaction_uuid', $decoded['transaction_uuid'] ?? '')->first();

        if (!$sale) {
            return response()->json(['message' => 'Sale not found'], 404);
        }

        // null = validation passed, proceed; non-null = already paid, short-circuit
        return $sale->payment_status === 'paid'
            ? response()->json(['message' => 'Payment already verified', 'sale' => $sale->load('items')])
            : null;
    }
}
