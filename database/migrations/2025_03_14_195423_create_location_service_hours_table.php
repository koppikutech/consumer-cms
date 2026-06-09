<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLocationServiceHoursTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    
    public function up(): void
    {
        Schema::create('location_service_hours', function (Blueprint $table) {
            $table->increments('id')->primary();
            $table->string('location_id')->nullable();
            
            $table->string('mon_operatinghrs')->nullable();
            $table->string('mon_starttime')->nullable();
            $table->string('mon_endtime')->nullable();
            
            $table->string('tue_operatinghrs')->nullable();
            $table->string('tue_starttime')->nullable();
            $table->string('tue_endtime')->nullable();
            
            $table->string('wed_operatinghrs')->nullable();
            $table->string('wed_starttime')->nullable();
            $table->string('wed_endtime')->nullable();
            
            $table->string('thurs_operatinghrs')->nullable();
            $table->string('thurs_starttime')->nullable();
            $table->string('thurs_endtime')->nullable();
            
            $table->string('fri_operatinghrs')->nullable();
            $table->string('fri_starttime')->nullable();
            $table->string('fri_endtime')->nullable();
            
            $table->string('sat_operatinghrs')->nullable();
            $table->string('sat_starttime')->nullable();
            $table->string('sat_endtime')->nullable();
            
            $table->string('sun_operatinghrs')->nullable();
            $table->string('sun_starttime')->nullable();
            $table->string('sun_endtime')->nullable();
            
            $table->string('hol_operatinghrs')->nullable();
            $table->string('hol_starttime')->nullable();
            $table->string('hol_endtime')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_service_hours');
    }
} 