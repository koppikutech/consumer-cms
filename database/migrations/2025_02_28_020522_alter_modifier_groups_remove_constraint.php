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
        Schema::table('modifier_groups', function (Blueprint $table) {
            // Drop the existing unique constraint
            $table->dropUnique('modifier_groups_sequence_number_unique');
        });
    }

    public function down()
    {
        Schema::table('modifier_groups', function (Blueprint $table) {
            $table->unique('sequence_number');
        });
    }
};
