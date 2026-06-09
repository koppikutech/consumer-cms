<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class RoomServiceSeeder extends Seeder
{
    public function run(): void
    {
        SystemSetting::firstOrCreate(
            ['code' => 'room_service_fee_item_code'],
            ['name' => 'Room Service Fee Item Code', 'value' => 'RS-FEE', 'type' => 'input']
        );
    }
}
