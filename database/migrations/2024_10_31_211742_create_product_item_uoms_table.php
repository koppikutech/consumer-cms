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
        Schema::create('product_item_uoms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_item_id')->constrained()->onDelete('cascade');
            $table->string('uom_code', 10);
            $table->string('description', 100)->nullable();
            $table->decimal('conversion_rate', 8, 2);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_item_uoms');
    }
};
