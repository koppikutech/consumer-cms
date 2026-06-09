<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdvocadoVouchersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('advocado_vouchers', function (Blueprint $table) {
            $table->id();
            $table->uuid('campaign_id')->unique(); // This will store the 'id' from API
            $table->string('item_name')->nullable();
            $table->decimal('item_price', 10, 2)->nullable();
            $table->string('voucher_type')->nullable();
            $table->decimal('voucher_value', 10, 2)->nullable();
            $table->string('type');
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->integer('days_to_expire')->nullable();
            $table->timestamp('expiry_date')->nullable();
            $table->string('currency')->nullable();
            $table->string('authentication')->nullable();
            $table->integer('user_claim_limit')->nullable();
            $table->json('enabled_outlets')->nullable();
            $table->string('category')->nullable();
            $table->json('top_up')->nullable();
            $table->json('ext_sku_mapping')->nullable();
            $table->json('ext_product_category')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('advocado_vouchers');
    }
} 