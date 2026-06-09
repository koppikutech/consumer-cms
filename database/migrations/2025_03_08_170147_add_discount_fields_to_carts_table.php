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
        Schema::table('carts', function (Blueprint $table) {
            $table->unsignedBigInteger('voucher_id')->nullable()->after('redeem_id');
            $table->string('discount_code')->nullable()->after('voucher_id');
            $table->string('discount_type')->nullable()->after('discount_code');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('discount_type');
            $table->decimal('discounted_price', 10, 2)->nullable()->after('discount_amount');
            
            // Add foreign key constraint
            $table->foreign('voucher_id')->references('id')->on('zq_vouchers')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->dropColumn('voucher_id');
            $table->dropColumn('discount_code');
            $table->dropColumn('discount_type');
            $table->dropColumn('discount_amount');
            $table->dropColumn('discounted_price');
        });
    }
};
