<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function show(): JsonResponse
    {
        // Each tenant's database has exactly one settings row.
        // firstOrCreate with no search keys creates the row if it doesn't exist yet.
        $settings = Setting::firstOrCreate([]);

        return response()->json($settings);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'shop_name'        => 'required|string|max:255',
            'shop_address'     => 'nullable|string',
            'shop_phone'       => 'nullable|string|max:20',
            'shop_email'       => 'nullable|email',
            'default_vat_rate' => 'required|numeric|min:0|max:100',
            'currency_symbol'  => 'required|string|max:10',
            'invoice_prefix'   => 'required|string|max:10',
            'purchase_prefix'  => 'required|string|max:10',
        ]);

        $settings = Setting::firstOrCreate([]);
        $settings->update($request->only([
            'shop_name', 'shop_address', 'shop_phone', 'shop_email',
            'default_vat_rate', 'currency_symbol', 'invoice_prefix', 'purchase_prefix',
        ]));

        return response()->json($settings);
    }

    public function uploadLogo(Request $request): JsonResponse
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $settings = Setting::firstOrCreate([]);

        if ($settings->shop_logo) {
            Storage::disk('public')->delete($settings->shop_logo);
        }

        $path = $request->file('logo')->store('logos', 'public');
        $settings->update(['shop_logo' => $path]);

        return response()->json([
            'message'  => 'Logo uploaded successfully',
            'logo_url' => url(Storage::url($path)),
        ]);
    }
}
