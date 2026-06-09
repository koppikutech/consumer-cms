<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('zeoniq_ref_id')->after('order_ref_id')->nullable();
            $table->string('razorpay_ref_id')->after('zeoniq_ref_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('zq_vouchers', function (Blueprint $table) {
            $table->dropColumn('zeoniq_ref_id');
            $table->dropColumn('razorpay_ref_id');
        });
    }
};
