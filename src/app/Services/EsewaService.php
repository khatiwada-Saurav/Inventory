<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EsewaService
{
    // ──────────────────────────────────────────────────────────────────────────
    // Signature helpers
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Build the HMAC-SHA256 signature for the initiation payload.
     *
     * eSewa requires exactly this field order:
     *   total_amount=<X>,transaction_uuid=<Y>,product_code=<Z>
     */
    public function generateSignature(string $totalAmount, string $transactionUuid): string
    {
        $message = "total_amount={$totalAmount},transaction_uuid={$transactionUuid},product_code=" . config('services.esewa.product_code');

        return base64_encode(hash_hmac('sha256', $message, config('services.esewa.secret'), true));
    }

    /**
     * Verify the signature on the response data returned by eSewa.
     *
     * The response JSON includes `signed_field_names` which lists the fields
     * (in order) that were signed.  We rebuild the message from those fields
     * and compare HMAC digests in constant time to prevent timing attacks.
     *
     * @param  array<string, string>  $data  Decoded JSON from eSewa's Base64 response
     */
    public function verifySignature(array $data): bool
    {
        $signedFields = explode(',', $data['signed_field_names'] ?? '');

        $message = collect($signedFields)
            ->map(fn (string $field) => "{$field}={$data[$field]}")
            ->implode(',');

        $expected = base64_encode(hash_hmac('sha256', $message, config('services.esewa.secret'), true));

        return hash_equals($expected, $data['signature'] ?? '');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Status API
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Call the eSewa transaction-status API.
     *
     * Returns the decoded JSON array, e.g.:
     *   ['status' => 'COMPLETE', 'ref_id' => '...', ...]
     *
     * @return array<string, mixed>
     */
    public function checkStatus(string $transactionUuid, string $totalAmount): array
    {
        $response = Http::get(config('services.esewa.status_url'), [
            'product_code'     => config('services.esewa.product_code'),
            'transaction_uuid' => $transactionUuid,
            'total_amount'     => $totalAmount,
        ]);

        return $response->json() ?? [];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────────────────

    /** Generate a unique transaction UUID for a new eSewa payment. */
    public function newTransactionUuid(): string
    {
        return Str::uuid()->toString();
    }
}
