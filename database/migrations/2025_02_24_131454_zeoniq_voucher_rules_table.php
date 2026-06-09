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
        Schema::create('zq_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->enum('discount_type', ['fixed', 'percentage']);
            $table->decimal('discount_value', 10, 2);
            $table->decimal('max_discount_amount', 10, 2)->nullable();
            $table->integer('usage_limit')->nullable();
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'expired'])->default('active');
            $table->enum('apply_order', ['highest_to_lowest', 'lowest_to_highest'])->default('highest_to_lowest');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('zq_voucher_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('zq_vouchers')->onDelete('cascade');
            $table->enum('location_type', ['all', 'specific_outlet', 'specific_state']);
            $table->unsignedBigInteger('location_id')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('zq_voucher_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('zq_vouchers')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained('product_items')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('zq_voucher_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('zq_vouchers')->onDelete('cascade');
            $table->unsignedInteger('customer_id');
            $table->unsignedBigInteger('order_id');
            $table->decimal('applied_discount', 10, 2);
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('customer_id')
                ->references('id')
                ->on('customers')
                ->onDelete('cascade');
            
            $table->foreign('order_id')
                ->references('id')
                ->on('orders')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('zq_voucher_redemptions');
        Schema::dropIfExists('zq_voucher_products');
        Schema::dropIfExists('zq_voucher_locations');
        Schema::dropIfExists('zq_vouchers');
    }
};
