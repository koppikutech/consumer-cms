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
        $row = DB::table('information_schema.statistics')
            ->where('table_schema', $dbName)
            ->where('table_name', $table)
            ->where('index_name', $indexName)
            ->first();

        return $row !== null;
    }

    public function up(): void
    {
        if (Schema::hasTable('modifier_groups') && Schema::hasColumn('modifier_groups', 'code')) {
            if (!$this->hasIndex('modifier_groups', 'modifier_groups_code_idx')) {
                Schema::table('modifier_groups', function (Blueprint $table) {
                    $table->index('code', 'modifier_groups_code_idx');
                });
            }
        }

        if (Schema::hasTable('modifiers') && Schema::hasColumn('modifiers', 'code')) {
            if (!$this->hasIndex('modifiers', 'modifiers_code_idx')) {
                Schema::table('modifiers', function (Blueprint $table) {
                    $table->index('code', 'modifiers_code_idx');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('modifier_groups') && $this->hasIndex('modifier_groups', 'modifier_groups_code_idx')) {
            Schema::table('modifier_groups', function (Blueprint $table) {
                $table->dropIndex('modifier_groups_code_idx');
            });
        }

        if (Schema::hasTable('modifiers') && $this->hasIndex('modifiers', 'modifiers_code_idx')) {
            Schema::table('modifiers', function (Blueprint $table) {
                $table->dropIndex('modifiers_code_idx');
            });
        }
    }
};
