<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('room_service_spot_id')->nullable()->after('payment_response_json');
            $table->dateTime('room_service_time')->nullable()->after('room_service_spot_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['room_service_spot_id', 'room_service_time']);
        });
    }
};
