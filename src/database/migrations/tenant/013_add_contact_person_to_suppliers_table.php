<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::connection('tenant')->table('suppliers', function (Blueprint $table) {
            $table->string('contact_person')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->table('suppliers', function (Blueprint $table) {
            $table->dropColumn('contact_person');
        });
    }
};
