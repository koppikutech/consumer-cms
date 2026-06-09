<?php
// database/migrations/2026_06_08_100002_add_room_service_spot_id_to_orders_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('room_service_spot_id')
                  ->nullable()
                  ->after('req_time')
                  ->constrained('room_service_spots')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['room_service_spot_id']);
            $table->dropColumn('room_service_spot_id');
        });
    }
};
