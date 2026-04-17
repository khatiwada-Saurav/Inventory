<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $connection = 'tenant';

    public function up(): void
    {
        DB::connection('tenant')->statement(
            "ALTER TABLE sales MODIFY payment_method ENUM('cash','online','esewa','khalti','fonepay') NOT NULL DEFAULT 'cash'"
        );
    }

    public function down(): void
    {
        DB::connection('tenant')->statement(
            "ALTER TABLE sales MODIFY payment_method ENUM('cash','online') NOT NULL DEFAULT 'cash'"
        );
    }
};
