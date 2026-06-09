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
        // Check the schema first
        $redemptionsColumns = DB::getSchemaBuilder()->getColumnListing('zq_voucher_redemptions');
        $cartsColumns = DB::getSchemaBuilder()->getColumnListing('carts');
        
        \Log::info('Redemptions columns: ' . implode(', ', $redemptionsColumns));
        \Log::info('Carts columns: ' . implode(', ', $cartsColumns));
        
        // Fix any Cart items with incorrect discount amounts
        DB::statement("
            UPDATE carts c
            JOIN zq_vouchers v ON c.voucher_id = v.id
            SET c.discount_amount = 450,
                c.discounted_price = c.total_price - 4.50
            WHERE v.discount_value = 5 
            AND v.discount_type = 'percentage'
            AND v.disc_method = 'P'
            AND c.discount_amount < 400
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Not needed as this is a data fix
    }
}; 