<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('curlec_webhook_responses', function (Blueprint $table) {
            $table->id();
            $table->string('entity');
            $table->string('account_id');
            $table->string('event');
            $table->json('contains');
            $table->json('payload');
            $table->string('payment_id')->nullable();
            $table->string('order_id')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('currency')->nullable();
            $table->string('status')->nullable();
            $table->string('method')->nullable();
            $table->json('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('curlec_webhook_responses');
    }
}; 