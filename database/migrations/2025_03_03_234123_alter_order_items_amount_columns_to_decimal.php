<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterOrderItemsAmountColumnsToDecimal extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('unit_price', 10, 2)->change();
            $table->decimal('net_amount', 10, 2)->change();
            $table->decimal('discount_amount', 10, 2)->change();
            $table->decimal('tax_amount', 10, 2)->change();
            $table->decimal('charge_amount', 10, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->integer('unit_price')->change();
            $table->integer('net_amount')->change();
            $table->integer('discount_amount')->change();
            $table->integer('tax_amount')->change();
            $table->integer('charge_amount')->change();
        });
    }
} 