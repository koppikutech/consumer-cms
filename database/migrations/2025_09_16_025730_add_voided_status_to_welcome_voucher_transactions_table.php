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
            // Modify the status enum to include 'voided'
            $table->enum('status', ['pending', 'success', 'failed', 'voided'])->default('pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('welcome_voucher_transactions', function (Blueprint $table) {
            // Revert the status enum to original values
            $table->enum('status', ['pending', 'success', 'failed'])->default('pending')->change();
        });
    }
};
