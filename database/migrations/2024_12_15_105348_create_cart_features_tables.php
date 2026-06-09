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
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('item_code');
            $table->string('item_title');
            $table->integer('quantity');
            $table->decimal('base_price', 10, 2);
            $table->decimal('total_price', 10, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade');
        });

        Schema::create('cart_modifiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cart_id');
            $table->string('modifier_group_code');
            $table->string('modifier_group_title');
            $table->string('modifier_code');
            $table->string('modifier_title');
            $table->decimal('price', 10, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('cart_id')
                  ->references('id')
                  ->on('carts')
                  ->onDelete('cascade');
        });

        Schema::create('cart_sub_modifiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cart_modifier_id');
            $table->string('sub_modifier_group_code');
            $table->string('sub_modifier_group_title');
            $table->string('sub_modifier_code');
            $table->string('sub_modifier_title');
            $table->decimal('price', 10, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('cart_modifier_id')
                  ->references('id')
                  ->on('cart_modifiers')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carts');
        Schema::dropIfExists('cart_modifiers');
        Schema::dropIfExists('cart_sub_modifiers');
    }
};
