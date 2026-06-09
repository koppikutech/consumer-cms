<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $indexName): bool
    {
        $dbName = DB::getDatabaseName();

        return DB::table('information_schema.statistics')
            ->where('table_schema', $dbName)
            ->where('table_name', $table)
            ->where('index_name', $indexName)
            ->exists();
    }

    public function up(): void
    {
        // Hot lookup in addToCart: where user_id + item_code + modifier_hash
        if (Schema::hasTable('carts')) {
            if (!$this->hasIndex('carts', 'carts_user_item_modifier_idx')) {
                Schema::table('carts', function (Blueprint $table) {
                    $table->index(['user_id', 'item_code', 'modifier_hash'], 'carts_user_item_modifier_idx');
                });
            }
        }

        // Hot lookup in getProduct redeem path: where zeoniq_item_id = ?
        if (Schema::hasTable('product_items') && Schema::hasColumn('product_items', 'zeoniq_item_id')) {
            if (!$this->hasIndex('product_items', 'product_items_zeoniq_item_id_idx')) {
                Schema::table('product_items', function (Blueprint $table) {
                    $table->index('zeoniq_item_id', 'product_items_zeoniq_item_id_idx');
                });
            }
        }

        // Hot joins/filters: product_item_id + status (+ deleted_at), plus menu_set linkage
        if (Schema::hasTable('menu_items')) {
            if (!$this->hasIndex('menu_items', 'menu_items_product_status_deleted_menu_set_idx')) {
                Schema::table('menu_items', function (Blueprint $table) {
                    $table->index(
                        ['product_item_id', 'status', 'deleted_at', 'menu_set_id'],
                        'menu_items_product_status_deleted_menu_set_idx'
                    );
                });
            }

            if (!$this->hasIndex('menu_items', 'menu_items_menu_set_status_deleted_idx')) {
                Schema::table('menu_items', function (Blueprint $table) {
                    $table->index(['menu_set_id', 'status', 'deleted_at'], 'menu_items_menu_set_status_deleted_idx');
                });
            }
        }

        // Hot filter in outlet scoping: location_id + deleted_at
        if (Schema::hasTable('menu_sets')) {
            if (!$this->hasIndex('menu_sets', 'menu_sets_location_deleted_idx')) {
                Schema::table('menu_sets', function (Blueprint $table) {
                    $table->index(['location_id', 'deleted_at'], 'menu_sets_location_deleted_idx');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('carts') && $this->hasIndex('carts', 'carts_user_item_modifier_idx')) {
            Schema::table('carts', function (Blueprint $table) {
                $table->dropIndex('carts_user_item_modifier_idx');
            });
        }

        if (Schema::hasTable('product_items') && $this->hasIndex('product_items', 'product_items_zeoniq_item_id_idx')) {
            Schema::table('product_items', function (Blueprint $table) {
                $table->dropIndex('product_items_zeoniq_item_id_idx');
            });
        }

        if (Schema::hasTable('menu_items') && $this->hasIndex('menu_items', 'menu_items_product_status_deleted_menu_set_idx')) {
            Schema::table('menu_items', function (Blueprint $table) {
                $table->dropIndex('menu_items_product_status_deleted_menu_set_idx');
            });
        }

        if (Schema::hasTable('menu_items') && $this->hasIndex('menu_items', 'menu_items_menu_set_status_deleted_idx')) {
            Schema::table('menu_items', function (Blueprint $table) {
                $table->dropIndex('menu_items_menu_set_status_deleted_idx');
            });
        }

        if (Schema::hasTable('menu_sets') && $this->hasIndex('menu_sets', 'menu_sets_location_deleted_idx')) {
            Schema::table('menu_sets', function (Blueprint $table) {
                $table->dropIndex('menu_sets_location_deleted_idx');
            });
        }
    }
};
