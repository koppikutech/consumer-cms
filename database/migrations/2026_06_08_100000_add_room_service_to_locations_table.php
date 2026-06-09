<?php
// database/migrations/2026_06_08_100000_add_room_service_to_locations_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->boolean('room_service_enabled')->default(false)->after('hide_go_flag');
            $table->json('room_service_hours')->nullable()->after('room_service_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn(['room_service_enabled', 'room_service_hours']);
        });
    }
};
