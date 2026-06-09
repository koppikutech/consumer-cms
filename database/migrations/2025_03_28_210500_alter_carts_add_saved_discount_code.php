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
            if (!Schema::hasColumn('carts', 'saved_discount_code')) {
                $table->string('saved_discount_code')->nullable('')->after('discount_code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void 
    {
        Schema::table('carts', function (Blueprint $table) {
            if (Schema::hasColumn('carts', 'saved_discount_code')) {
                $table->dropColumn('saved_discount_code');
            }
        });
    }
};
