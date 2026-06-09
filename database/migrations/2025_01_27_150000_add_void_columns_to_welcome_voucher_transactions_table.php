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
        Schema::table('welcome_voucher_transactions', function (Blueprint $table) {
            $table->json('void_response')->nullable()->after('advocado_response');
            $table->enum('void_status', ['success', 'failed', 'exception'])->nullable()->after('void_response');
            $table->timestamp('voided_at')->nullable()->after('void_status');
            $table->string('void_reason', 255)->nullable()->after('voided_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('welcome_voucher_transactions', function (Blueprint $table) {
            $table->dropColumn(['void_response', 'void_status', 'voided_at', 'void_reason']);
        });
    }
};
