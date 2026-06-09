<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('crm_id', 50)->index();
            $table->string('first_name', 255)->nullable();
            $table->string('middle_name', 255)->nullable();
            $table->string('last_name', 255)->nullable();
            $table->string('address1', 50)->nullable();
            $table->string('address2', 50)->nullable();
            $table->string('address3', 50)->nullable();
            $table->string('city', 50)->nullable();
            $table->string('postal_code', 15)->nullable();
            $table->string('country_code', 3)->nullable();
            $table->string('state_code', 3)->nullable();
            $table->string('email', 50)->nullable()->unique();
            $table->date('date_of_birth')->nullable();
            $table->string('mobile_no', 15)->unique();
            $table->string('ref_no', 25)->nullable(); 
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('distance_km', 5, 2)->nullable();
            $table->text('remarks')->nullable(); 
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customers');
    }
}