<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('menu_sets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->enum('status', ['A', 'U'])->comment('A = Available, U = Unavailable');
            $table->enum('menu_type', ['D', 'P', 'I'])->comment('D = Delivery, P = Pickup, I = Dine-in');
            $table->integer('sequence_no')->default(0)->unique();
            $table->text('serv_hours')->nullable();
            $table->unsignedInteger('location_id'); 
            $table->foreign('location_id')
                ->references('id')
                ->on('locations')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_sets');
    }
};
