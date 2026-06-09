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
            $table->string('status')->default('pending')->after('customer_id');
            $table->foreignId('cart_id')->nullable()->after('order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zq_voucher_redemptions', function (Blueprint $table) {
            $table->dropColumn('status');
            $table->dropColumn('cart_id');
        });
    }
};
