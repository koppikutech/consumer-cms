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
        Schema::table('zq_vouchers', function (Blueprint $table) {
            $table->tinyInteger('source_flag')->nullable()->after('apply_order');
            $table->string('apply_method', 1)->nullable()->after('source_flag');
            $table->string('disc_method', 1)->nullable()->after('apply_method');
            $table->string('base_flag', 1)->nullable()->after('disc_method');
            $table->tinyInteger('member_flag')->nullable()->after('base_flag');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zq_vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'source_flag',
                'apply_method',
                'disc_method',
                'base_flag',
                'member_flag'
            ]);
        });
    }
};
