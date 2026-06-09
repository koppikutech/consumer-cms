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
        Schema::table('z_discounts', function (Blueprint $table) {
            $table->decimal('disc_value', 10, 2)->nullable()->after('disc_method')->comment('Actual discount value (amount or percentage)');
            $table->string('disc_value_type', 10)->nullable()->after('disc_value')->comment('Type of value (fixed, percentage, net_price, qty_value)');
            $table->decimal('disc_qty', 10, 2)->nullable()->after('disc_value_type')->comment('Quantity for per-quantity discounts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('z_discounts', function (Blueprint $table) {
            $table->dropColumn(['disc_value', 'disc_value_type', 'disc_qty']);
        });
    }
};
