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
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('order_response_id')->after('curlec_collection_id')->nullable();
            $table->string('payment_response_id')->after('order_response_id')->nullable();
            $table->renameColumn('response_data', 'order_response_json');
            $table->json('payment_response_json')->after('order_response_json')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('order_response_id');
            $table->dropColumn('payment_response_id');
            $table->dropColumn('payment_response_json');
            $table->renameColumn('order_response_json', 'response_data');
        });
    }
};
