<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ServiceHour;
use App\Models\MenuSet;

class ServiceHoursTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menuSet = MenuSet::first();

        ServiceHour::create([
            'menu_set_id' => $menuSet->id,
            'day_of_week' => 'Mon',
            'period_type' => 'P',
        ]);

        ServiceHour::create([
            'menu_set_id' => $menuSet->id,
            'day_of_week' => 'Tue',
            'period_type' => 'O',
        ]);
    }
}
