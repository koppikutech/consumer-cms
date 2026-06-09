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
         Schema::table('zq_vouchers', function (Blueprint $table) {
            $table->decimal('min_discount_amount', 10, 2)->nullable()->after('max_discount_amount');
            $table->boolean('is_stackable', 10, 2)->default(false)->after('min_discount_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zq_vouchers', function (Blueprint $table) {
            $table->dropColumn('min_discount_amount');
            $table->dropColumn('is_stackable');
        });
    }
};
