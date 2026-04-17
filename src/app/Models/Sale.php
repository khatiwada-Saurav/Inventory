<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasUuids;

    protected $connection = 'tenant';

    protected $fillable = [
        'invoice_number', 'sale_date', 'subtotal',
        'discount_amount', 'vat_rate', 'vat_amount',
        'total_amount', 'payment_method',
        'customer_name', 'notes',
        'esewa_transaction_uuid', 'khalti_pidx', 'fonepay_prn', 'payment_status',
    ];

    protected $casts = [
        'sale_date'       => 'date',
        'subtotal'        => 'float',
        'discount_amount' => 'float',
        'vat_rate'        => 'float',
        'vat_amount'      => 'float',
        'total_amount'    => 'float',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
