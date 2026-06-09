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
            $table->string('discount_method', 10)->nullable()->after('voucher_id')->comment('Discount method (P,V,N,Q,F,U)');
            $table->text('affected_items')->nullable()->after('applied_discount')->comment('JSON data of affected items');
            $table->string('discount_type', 50)->nullable()->after('discount_method')->comment('Discount type (percentage, fixed, etc)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zq_voucher_redemptions', function (Blueprint $table) {
            $table->dropColumn('discount_method');
            $table->dropColumn('affected_items');
            $table->dropColumn('discount_type');
        });
    }
};
