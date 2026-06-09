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
        Schema::table('banner_images', function (Blueprint $table) {
            $table->integer('order_number')->default(0);
        });
    }

    public function down()
    {
        Schema::table('banner_images', function (Blueprint $table) {
            $table->dropColumn('order_number');
        });
    }
};
