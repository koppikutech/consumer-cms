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
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_set_id')->constrained('menu_sets')->onDelete('cascade');
            $table->foreignId('product_item_id')->constrained('product_items')->onDelete('cascade');
            $table->enum('status', ['A', 'U'])->comment('A = Available, U = Unavailable');
            $table->decimal('base_price', 10, 2);
            $table->string('thumbnail')->nullable();
            $table->integer('sequence_number')->unique();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
