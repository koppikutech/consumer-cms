<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('zq_voucher_redemptions', function (Blueprint $table) {
            $table->timestamp('redeemed_at')->nullable()->after('affected_items')
                ->comment('Timestamp when the voucher was redeemed (completed)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zq_voucher_redemptions', function (Blueprint $table) {
            $table->dropColumn('redeemed_at');
        });
    }
};
