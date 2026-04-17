<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class KhaltiService
{
    /**
     * Call Khalti's ePay initiate API.
     * Amount must be in paisa (NPR × 100).
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function initiate(array $params): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'key ' . config('services.khalti.secret_key'),
        ])->post(config('services.khalti.initiate_url'), $params);

        return $response->json() ?? [];
    }

    /**
     * Call Khalti's ePay lookup API to verify a transaction.
     *
     * @return array<string, mixed>
     */
    public function lookup(string $pidx): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'key ' . config('services.khalti.secret_key'),
        ])->post(config('services.khalti.lookup_url'), ['pidx' => $pidx]);

        return $response->json() ?? [];
    }
}
