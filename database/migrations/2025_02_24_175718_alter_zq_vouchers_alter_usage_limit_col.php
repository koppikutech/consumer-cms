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
        Schema::table('zq_vouchers', function (Blueprint $table) {
            // First modify the existing column to allow for proper conversion
            $table->string('usage_limit', 50)->nullable()->change();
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
            $table->integer('usage_limit')->nullable()->change();
        });
    }
};
