<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            // UUID we generate when an eSewa payment is initiated — used to look up
            // the sale when eSewa redirects back with a transaction_uuid in the response.
            $table->string('esewa_transaction_uuid')->nullable()->after('payment_method');

            // Tracks whether an eSewa payment was completed.
            // NULL   = not an eSewa sale (cash / other method)
            // pending = eSewa flow started but not yet verified
            // paid    = eSewa status API confirmed COMPLETE
            // failed  = eSewa reported failure / verification error
            $table->enum('payment_status', ['pending', 'paid', 'failed'])->nullable()->after('esewa_transaction_uuid');
        });

        // Extend the payment_method enum to include esewa and khalti.
        // ALTER TABLE is needed because Blueprint::change() would require doctrine/dbal.
        DB::statement("ALTER TABLE sales MODIFY COLUMN payment_method ENUM('cash', 'online', 'esewa', 'khalti') NOT NULL DEFAULT 'cash'");
    }

    public function down(): void
    {
        // Revert enum before dropping columns
        DB::statement("ALTER TABLE sales MODIFY COLUMN payment_method ENUM('cash', 'online') NOT NULL DEFAULT 'cash'");

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['esewa_transaction_uuid', 'payment_status']);
        });
    }
};
