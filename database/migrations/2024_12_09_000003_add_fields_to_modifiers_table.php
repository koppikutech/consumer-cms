<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldsToModifiersTable extends Migration
{
    public function up()
    {
        Schema::table('modifiers', function (Blueprint $table) {
            $table->string('code')->after('id');
            $table->string('title')->after('code');
            // name column will be removed as we'll use title instead
        });
    }

    public function down()
    {
        Schema::table('modifiers', function (Blueprint $table) {
            $table->dropColumn(['code', 'title']);
        });
    }
} 