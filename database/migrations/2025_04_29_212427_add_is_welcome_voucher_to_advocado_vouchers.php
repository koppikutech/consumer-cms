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
        Schema::table('advocado_vouchers', function (Blueprint $table) {
            //tinyInteger
            $table->tinyInteger('is_welcome_voucher')->default(0)->after('campaign_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('advocado_vouchers', function (Blueprint $table) {
            $table->dropColumn('is_welcome_voucher');
        });
    }
};
