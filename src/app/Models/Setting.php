<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    use HasUuids;

    protected $connection = 'tenant';

    protected $fillable = [
        'shop_name', 'shop_address', 'shop_phone',
        'shop_email', 'shop_logo', 'default_vat_rate',
        'currency_symbol', 'invoice_prefix', 'purchase_prefix',
    ];

    protected $casts = [
        'default_vat_rate' => 'float',
    ];

    protected function shopLogo(): Attribute
    {
        return Attribute::get(
            fn ($value) => $value ? url(Storage::url($value)) : null
        );
    }
}
