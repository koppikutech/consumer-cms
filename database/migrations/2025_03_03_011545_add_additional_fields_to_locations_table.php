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
        Schema::table('locations', function (Blueprint $table) {
            $table->string('address2')->nullable()->after('address');
            $table->string('address3')->nullable()->after('address2');
            $table->decimal('loc_size', 10, 2)->nullable()->after('loc_group_code');
            $table->decimal('loc_rental', 10, 2)->nullable()->after('loc_size');
            $table->string('loc_catg_code')->nullable()->after('loc_rental');
            $table->string('loc_catg2_code')->nullable()->after('loc_catg_code');
            $table->string('loc_catg3_code')->nullable()->after('loc_catg2_code');
            $table->string('region_code')->nullable()->after('state_code');
            $table->string('area_code')->nullable()->after('region_code');
            $table->string('pos_spt_code')->nullable();
            $table->string('pos_spt_tag')->nullable();
            $table->string('tax_cond_code')->nullable();
            $table->integer('session_method')->nullable();
            $table->integer('stock_mode_flag')->nullable();
            $table->integer('stock_control_flag')->nullable();
            $table->dateTime('stock_start_date')->nullable();
            $table->string('interface_data1')->nullable();
            $table->string('interface_data2')->nullable();
            $table->integer('biz_hours')->nullable();
            $table->string('timezone')->nullable();
            $table->boolean('suspend_online_flag')->default(false);
            $table->string('blk_order_type_list')->nullable();
            $table->boolean('hide_go_flag')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn([
                'address2',
                'address3',
                'loc_size',
                'loc_rental',
                'loc_catg_code',
                'loc_catg2_code',
                'loc_catg3_code',
                'region_code',
                'area_code',
                'pos_spt_code',
                'pos_spt_tag',
                'tax_cond_code',
                'session_method',
                'stock_mode_flag',
                'stock_control_flag',
                'stock_start_date',
                'interface_data1',
                'interface_data2',
                'biz_hours',
                'timezone',
                'suspend_online_flag',
                'blk_order_type_list',
                'hide_go_flag'
            ]);
        });
    }
};
