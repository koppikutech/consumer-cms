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
        Schema::table('cart_modifiers', function (Blueprint $table) {
            if (!Schema::hasColumn('cart_modifiers', 'modifier_before_redeem')) {
                $table->string('modifier_before_redeem')->nullable()->after('modifier_title');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cart_modifiers', function (Blueprint $table) {
            if (Schema::hasColumn('cart_modifiers', 'modifier_before_redeem')) {
                $table->dropColumn('modifier_before_redeem');
            }
        });
    }
};
