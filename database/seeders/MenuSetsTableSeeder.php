<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MenuSet;
use App\Models\Location;

class MenuSetsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Fetch locations by name for reference
        $montKiara = Location::where('name', 'Mont Kiara Ground Floor')->first();
        $busanaMara = Location::where('name', 'Busana Menara Mara')->first();
        $centralMarket = Location::where('name', 'Central Market Kasturi Walk')->first();

        // Menu sets for Mont Kiara
        MenuSet::create([
            'name' => 'Breakfast',
            'description' => 'Morning menu items',
            'status' => 'A',
            'menu_type' => 'D', // Single enum value for menu_type
            'sequence_no' => 1,
            'serv_hours' => json_encode([
                'Mon' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '07:00', 'EndTime' => '10:00']]],
                'Tue' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '07:00', 'EndTime' => '10:00']]],
                'Wed' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '07:00', 'EndTime' => '10:00']]],
                'Thu' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '07:00', 'EndTime' => '10:00']]],
                'Fri' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '07:00', 'EndTime' => '10:00']]],
                'Sat' => ['PeriodType' => 'C', 'Periods' => []], // Closed on Saturday
                'Sun' => ['PeriodType' => 'O', 'Periods' => []], // Open 24 hours on Sunday
            ]),
            'location_id' => $montKiara->id,
        ]);

        // Menu sets for Busana Menara Mara
        MenuSet::create([
            'name' => 'Lunch',
            'description' => 'Afternoon menu items',
            'status' => 'A',
            'menu_type' => 'I', // Single enum value for menu_type
            'sequence_no' => 2,
            'serv_hours' => json_encode([
                'Mon' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '12:00', 'EndTime' => '15:00']]],
                'Tue' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '12:00', 'EndTime' => '15:00']]],
                'Wed' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '12:00', 'EndTime' => '15:00']]],
                'Thu' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '12:00', 'EndTime' => '15:00']]],
                'Fri' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '12:00', 'EndTime' => '15:00']]],
                'Sat' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '12:00', 'EndTime' => '15:00']]],
                'Sun' => ['PeriodType' => 'C', 'Periods' => []], // Closed on Sunday
            ]),
            'location_id' => $busanaMara->id,
        ]);

        // Additional menu sets for Central Market Kasturi Walk
        MenuSet::create([
            'name' => 'Dinner',
            'description' => 'Evening menu items',
            'status' => 'A',
            'menu_type' => 'P', // Single enum value for menu_type
            'sequence_no' => 3,
            'serv_hours' => json_encode([
                'Mon' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '18:00', 'EndTime' => '22:00']]],
                'Tue' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '18:00', 'EndTime' => '22:00']]],
                'Wed' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '18:00', 'EndTime' => '22:00']]],
                'Thu' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '18:00', 'EndTime' => '22:00']]],
                'Fri' => ['PeriodType' => 'P', 'Periods' => [['StartTime' => '18:00', 'EndTime' => '22:00']]],
                'Sat' => ['PeriodType' => 'O', 'Periods' => []], // Open 24 hours on Saturday
                'Sun' => ['PeriodType' => 'C', 'Periods' => []], // Closed on Sunday
            ]),
            'location_id' => $centralMarket->id,
        ]);
    }
}
