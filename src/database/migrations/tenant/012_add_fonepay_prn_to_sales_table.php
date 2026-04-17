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
            $table->string('fonepay_prn')->nullable()->after('khalti_pidx');
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->table('sales', function (Blueprint $table) {
            $table->dropColumn('fonepay_prn');
        });
    }
};
