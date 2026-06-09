<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Location;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            [
                'loc_code' => 'HQ',
                'name' => 'HQ',
                'address' => '-',
                'city' => '-',
                'postal_code' => '-',
                'country_code' => 'MYS',
                'state_code' => null,
                'latitude' => null,
                'longitude' => null,
                'is_active' => true,
                'status_flag' => 1
            ],
            [
                'loc_code' => 'LOC001',
                'name' => 'Mont Kiara Ground Floor',
                'address' => '1 Mont Kiara Mall, Ground Floor',
                'city' => 'Kuala Lumpur',
                'postal_code' => '50480',
                'country_code' => 'MYS',
                'state_code' => 'KUL',
                'latitude' => '3.1667',
                'longitude' => '101.6500',
                'is_active' => true,
                'status_flag' => 1
            ],
            [
                'loc_code' => 'LOC002',
                'name' => 'Busana Menara Mara',
                'address' => 'Menara Mara',
                'city' => 'Kuala Lumpur',
                'postal_code' => '50100',
                'country_code' => 'MYS',
                'state_code' => 'KUL',
                'latitude' => '3.1589',
                'longitude' => '101.6981',
                'is_active' => true,
                'status_flag' => 1
            ],
            [
                'loc_code' => 'LOC003',
                'name' => 'Central Market Kasturi Walk',
                'address' => 'Kasturi Walk, Central Market',
                'city' => 'Kuala Lumpur',
                'postal_code' => '50050',
                'country_code' => 'MYS',
                'state_code' => 'KUL',
                'latitude' => '3.1447',
                'longitude' => '101.6958',
                'is_active' => true,
                'status_flag' => 1
            ]
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(
                ['loc_code' => $location['loc_code']],
                $location
            );
        }
    }
}
