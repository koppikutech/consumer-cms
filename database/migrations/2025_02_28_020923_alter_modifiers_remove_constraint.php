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
        Schema::table('modifiers', function (Blueprint $table) {
            $table->dropUnique('modifiers_sequence_number_unique');
        });
    }
    
    public function down()
    {
        Schema::table('modifiers', function (Blueprint $table) {
            $table->unique('sequence_number');
        });
    }
};
