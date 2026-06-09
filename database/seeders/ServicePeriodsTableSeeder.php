<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ServicePeriod;
use App\Models\ServiceHour;

class ServicePeriodsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $serviceHour = ServiceHour::first();

        ServicePeriod::create([
            'service_hours_id' => $serviceHour->id,
            'start_time' => '08:00',
            'end_time' => '12:00',
        ]);

        ServicePeriod::create([
            'service_hours_id' => $serviceHour->id,
            'start_time' => '13:00',
            'end_time' => '17:00',
        ]);
    }
}
