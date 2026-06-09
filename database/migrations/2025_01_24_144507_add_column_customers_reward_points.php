<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->integer('cashback_reward_points')->default(0);
            $table->integer('cashback_prev_reward_points')->default(0);
        });
    }

    public function down()
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('cashback_reward_points');
            $table->dropColumn('cashback_prev_reward_points');
        });
    }
};
