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
        Schema::create('redeem_items', function (Blueprint $table) {
            $table->id();
            $table->string('redeem_id', 100); // Column for redeem ID
            $table->json('json_array'); // Column for storing JSON response
            $table->tinyInteger('is_used')->default(0); // Column for tracking usage, default is 0
            $table->timestamps();
            $table->softDeletes(); // Add soft deletes column
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('redeem_items');
    }
};
