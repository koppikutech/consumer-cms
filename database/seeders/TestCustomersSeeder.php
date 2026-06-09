<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class TestCustomersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $customers = [
            [
                'crm_id' => 'CRM001',
                'first_name' => 'John',
                'last_name' => 'Doe',
                'address1' => 'Jalan Bukit Bintang',
                'city' => 'Kuala Lumpur',
                'postal_code' => '50200',
                'country_code' => 'MYS',
                'state_code' => 'KUL',
                'email' => 'john.doe@example.com',
                'date_of_birth' => '1990-01-01',
                'mobile_no' => '+60123456789',
                'latitude' => '3.1667407667666256',
                'longitude' => '101.65004120940127',
                'is_active' => true,
            ],
            [
                'crm_id' => 'CRM002',
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'address1' => 'Jalan Ampang',
                'city' => 'Kuala Lumpur',
                'postal_code' => '50450',
                'country_code' => 'MYS',
                'state_code' => 'KUL',
                'email' => 'jane.smith@example.com',
                'date_of_birth' => '1992-05-15',
                'mobile_no' => '+60123456780',
                'latitude' => '3.1588674619541615',
                'longitude' => '101.6981406621516',
                'is_active' => true,
            ]
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(
                ['crm_id' => $customer['crm_id']],
                $customer
            );
        }
    }
} 