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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->string('order_ref_id')->unique();
            $table->string('loc_code');
            $table->string('order_type_code');
            $table->string('status_flag');
            $table->dateTime('order_time');
            $table->dateTime('req_time');
            $table->text('remarks')->nullable();
            $table->string('customer_name');
            $table->string('customer_mobile');
            $table->string('customer_email')->nullable();
            $table->string('customer_address1')->nullable();
            $table->string('customer_address2')->nullable();
            $table->string('customer_city')->nullable();
            $table->string('customer_postal')->nullable();
            $table->integer('subtotal');
            $table->integer('delivery_amount')->default(0);
            $table->integer('adjustment_amount')->default(0);
            $table->integer('total_amount');
            $table->json('zeoniq_response')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alter_orders');
    }
};
