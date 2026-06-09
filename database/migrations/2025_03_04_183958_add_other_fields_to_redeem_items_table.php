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
        Schema::table('redeem_items', function (Blueprint $table) {
            $table->integer('value')->nullable()->after('redeem_id');
            $table->string('item_sku',100)->nullable()->after('value');
            $table->integer('redeemPoint')->nullable()->after('item_sku');
            $table->string('type',100)->nullable()->after('redeemPoint');
            $table->text('description')->nullable()->after('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('redeem_items', function (Blueprint $table) {
            $table->dropColumn([
                'value',
                'item_sku',
                'redeemPoint',
                'type',
                'description'
            ]);
        });
    }
};
