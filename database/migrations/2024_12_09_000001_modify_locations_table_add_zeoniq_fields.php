<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyLocationsTableAddZeoniqFields extends Migration
{
    public function up()
    {
        Schema::table('locations', function (Blueprint $table) {
            // Make existing columns nullable
            $table->string('latitude')->nullable()->change();
            $table->string('longitude')->nullable()->change();
            
            // Add new columns
            $table->string('loc_group_code')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('mobile')->nullable();
            $table->integer('status_flag')->default(1);
            $table->string('row_version')->nullable();
        });
    }

    public function down()
    {
        Schema::table('locations', function (Blueprint $table) {
            // Drop new columns
            $table->dropColumn([
                'loc_group_code',
                'email',
                'phone',
                'mobile',
                'status_flag',
                'row_version'
            ]);
            
            // Revert nullable columns
            $table->decimal('latitude', 10, 8)->nullable(false)->change();
            $table->decimal('longitude', 11, 8)->nullable(false)->change();
        });
    }
} 