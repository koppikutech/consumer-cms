<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For MySQL, we need to modify the enum column
        DB::statement("ALTER TABLE welcome_voucher_transactions MODIFY COLUMN void_status ENUM('success', 'failed', 'exception', 'redeemed') NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'redeemed' from the enum
        DB::statement("ALTER TABLE welcome_voucher_transactions MODIFY COLUMN void_status ENUM('success', 'failed', 'exception') NULL");
    }
};
