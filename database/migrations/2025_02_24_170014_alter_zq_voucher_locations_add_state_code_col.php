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
        Schema::table('zq_voucher_locations', function (Blueprint $table) {
            $table->string('state_code', 10)->nullable()->after('location_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('zq_voucher_locations', function (Blueprint $table) {
            $table->dropColumn('state_code');
        });
    }
};
