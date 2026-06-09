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
            // Item-level discount fields
            $table->string('item_discount_code')->nullable()->after('saved_discount_code');
            $table->string('item_voucher_id')->nullable()->after('voucher_id');
            $table->string('item_saved_discount_code')->nullable()->after('item_discount_code');
            $table->string('item_discount_type')->nullable()->after('item_saved_discount_code');
            $table->decimal('item_discount_amount', 10, 2)->default(0)->after('item_discount_type');
            $table->decimal('item_discounted_price', 10, 2)->nullable()->after('item_discount_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropColumn([
                'item_discount_code',
                'item_voucher_id',
                'item_saved_discount_code', 
                'item_discount_type',
                'item_discount_amount',
                'item_discounted_price'
            ]);
        });
    }
}; 