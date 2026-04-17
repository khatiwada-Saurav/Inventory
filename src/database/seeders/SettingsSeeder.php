<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Insert default shop settings if not already set
        Setting::firstOrCreate(
            ['id' => 1],
            [
                'shop_name'       => 'My Shop',
                'shop_address'    => 'Kathmandu, Nepal',
                'shop_phone'      => '',
                'default_vat_rate' => 13.00, // Nepal standard VAT
                'currency_symbol' => 'Rs.',
                'invoice_prefix'  => 'INV',
                'purchase_prefix' => 'PO',
            ]
        );
    }
}
