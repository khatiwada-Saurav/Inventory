<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonepayService
{
    private string $merchantCode;
    private string $secretKey;
    private string $paymentUrl;
    private string $username;
    private string $password;
    private string $qrUrl;

    public function __construct()
    {
        $this->merchantCode = config('services.fonepay.merchant_code');
        $this->secretKey    = config('services.fonepay.secret_key');
        $this->paymentUrl   = config('services.fonepay.payment_url');
        $this->username     = config('services.fonepay.username', '');
        $this->password     = config('services.fonepay.password', '');
        $this->qrUrl        = config('services.fonepay.qr_url');
    }

    /**
     * Build the Fonepay redirect URL (GET) with HMAC-SHA512 signature.
     * Used as fallback if Dynamic QR is unavailable.
     *
     * Hash input: "PID,MD,PRN,AMT,CRN,DT,R1,R2,RU"
     */
    public function generatePaymentUrl(string $prn, float $amount, string $returnUrl, string $remarks = ''): string
    {
        $date      = date('m/d/Y');
        $amountStr = number_format($amount, 2, '.', '');
        $r1        = $remarks ?: 'Payment';
        $r2        = 'NA';

        $stringToHash = implode(',', [
            $this->merchantCode,
            'P',
            $prn,
            $amountStr,
            'NPR',
            $date,
            $r1,
            $r2,
            $returnUrl,
        ]);

        $dv = hash_hmac('sha512', $stringToHash, $this->secretKey);

        return $this->paymentUrl . '?' . http_build_query([
            'PID' => $this->merchantCode,
            'MD'  => 'P',
            'PRN' => $prn,
            'AMT' => $amountStr,
            'CRN' => 'NPR',
            'DT'  => $date,
            'R1'  => $r1,
            'R2'  => $r2,
            'RU'  => $returnUrl,
            'DV'  => $dv,
        ]);
    }

    /**
     * Call Fonepay's Dynamic QR API to get a scannable QR image.
     *
     * Hash input: "merchantCode,amount,prn"
     * Password is sent as MD5 hash.
     *
     * Returns base64-encoded PNG string, or null on failure.
     */
    public function generateDynamicQr(string $prn, float $amount, string $remarks = ''): ?string
    {
        $amountStr = number_format($amount, 2, '.', '');
        $dv        = hash_hmac('sha512', implode(',', [$this->merchantCode, $amountStr, $prn]), $this->secretKey);

        try {
            $response = Http::timeout(10)->post($this->qrUrl, [
                'merchantCode' => $this->merchantCode,
                'amount'       => $amountStr,
                'remarks'      => $remarks ?: 'Payment',
                'prn'          => $prn,
                'username'     => $this->username,
                'password'     => md5($this->password),
                'dv'           => $dv,
            ]);

            if (!$response->successful()) {
                Log::warning('Fonepay Dynamic QR failed', ['status' => $response->status(), 'body' => $response->body()]);
                return null;
            }

            return $this->extractQrFromResponse($response->header('Content-Type') ?? '', $response->body(), $response->json());

        } catch (\Throwable $e) {
            Log::warning('Fonepay Dynamic QR exception: ' . $e->getMessage());
            return null;
        }
    }

    /** @param  array<string, mixed>|null  $json */
    private function extractQrFromResponse(string $contentType, string $body, ?array $json): ?string
    {
        if (str_contains($contentType, 'image')) {
            return 'data:image/png;base64,' . base64_encode($body);
        }

        $qr = (string) ($json['qrMessage'] ?? $json['qr'] ?? $json['data'] ?? '');
        if (!$qr) {
            return null;
        }

        $prefix = (str_starts_with($qr, 'data:') || str_starts_with($qr, 'http')) ? '' : 'data:image/png;base64,';
        return $prefix . $qr;
    }

    /**
     * Verify the callback Fonepay sends to RU.
     *
     * Hash input: "PRN,P_AMT"
     * PS must be "true" for a successful payment.
     *
     * @param  array<string, string>  $params  Query params from RU redirect
     */
    public function verifyCallback(array $params): bool
    {
        $prn  = $params['PRN']   ?? '';
        $pAmt = $params['P_AMT'] ?? '';
        $ps   = $params['PS']    ?? '';
        $dv   = $params['DV']    ?? '';

        if ($ps !== 'true') {
            return false;
        }

        $calculated = hash_hmac('sha512', $prn . ',' . $pAmt, $this->secretKey);

        return hash_equals($calculated, $dv);
    }
}
