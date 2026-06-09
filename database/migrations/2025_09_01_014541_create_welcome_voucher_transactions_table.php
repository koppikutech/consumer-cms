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
        Schema::create('welcome_voucher_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('customer_id');
            $table->string('customer_crm_id'); // Store Advocado customer ID
            $table->json('advocado_vouchers'); // Store the vouchers that were credited
            $table->string('multicommit_id')->nullable(); // Store Advocado multicommit ID
            $table->json('advocado_response')->nullable(); // Store full Advocado API response
            $table->enum('status', ['pending', 'success', 'failed', 'voided'])->default('pending');
            $table->text('error_message')->nullable(); // Store error if transaction failed
            $table->timestamp('processed_at')->nullable(); // When the transaction was processed
            $table->timestamps();
            
            // Foreign key constraint
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            
            // Index for faster lookups
            $table->index(['customer_id', 'status']);
            $table->index('customer_crm_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('welcome_voucher_transactions');
    }
};
