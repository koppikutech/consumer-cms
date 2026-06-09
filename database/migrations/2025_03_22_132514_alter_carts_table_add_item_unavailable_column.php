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
        Schema::table('carts', function (Blueprint $table) {
            if (!Schema::hasColumn('carts', 'item_unavailable')) {
                $table->integer('item_unavailable')->default(0)->after('discounted_price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void 
    {
        Schema::table('carts', function (Blueprint $table) {
            if (Schema::hasColumn('carts', 'item_unavailable')) {
                $table->dropColumn('item_unavailable');
            }
        });
    }
};