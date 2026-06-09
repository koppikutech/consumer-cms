<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unique('order_response_id', 'transactions_order_response_id_unique');
            $table->unique('payment_response_id', 'transactions_payment_response_id_unique');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index('razorpay_ref_id', 'orders_razorpay_ref_id_index');
        });

        Schema::table('curlec_webhook_responses', function (Blueprint $table) {
            $table->string('event_hash')->nullable()->after('event');
            $table->unique('event_hash', 'curlec_webhook_event_hash_unique');
            $table->index('order_id', 'curlec_webhook_order_id_index');
            $table->index('payment_id', 'curlec_webhook_payment_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('curlec_webhook_responses', function (Blueprint $table) {
            $table->dropUnique('curlec_webhook_event_hash_unique');
            $table->dropIndex('curlec_webhook_order_id_index');
            $table->dropIndex('curlec_webhook_payment_id_index');
            $table->dropColumn('event_hash');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_razorpay_ref_id_index');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('transactions_order_response_id_unique');
            $table->dropUnique('transactions_payment_response_id_unique');
        });
    }
};
