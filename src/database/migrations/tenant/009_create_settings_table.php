<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('shop_name')->default('My Shop');
            $table->text('shop_address')->nullable();
            $table->string('shop_phone', 20)->nullable();
            $table->string('shop_email')->nullable();
            $table->string('shop_logo')->nullable();
            $table->decimal('default_vat_rate', 5, 2)->default(13.00);
            $table->string('currency_symbol', 10)->default('Rs.');
            $table->string('invoice_prefix', 10)->default('INV');
            $table->string('purchase_prefix', 10)->default('PO');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
