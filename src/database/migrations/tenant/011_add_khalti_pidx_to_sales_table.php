<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::connection('tenant')->table('sales', function (Blueprint $table) {
            $table->string('khalti_pidx')->nullable()->after('esewa_transaction_uuid');
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->table('sales', function (Blueprint $table) {
            $table->dropColumn('khalti_pidx');
        });
    }
};
