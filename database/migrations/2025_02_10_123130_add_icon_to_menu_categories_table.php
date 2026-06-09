<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIconToMenuCategoriesTable extends Migration
{
    public function up()
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->string('icon')->nullable()->after('title');
        });
    }

    public function down()
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
} 