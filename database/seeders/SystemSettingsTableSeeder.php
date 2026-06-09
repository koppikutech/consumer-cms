<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;

class SystemSettingsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('system_settings')->delete();
        
        \DB::table('system_settings')->insert(array (
            0 => 
            array (
                'id' => 1,
                'code' => 'SS001',
                'name' => 'Name',
                'value' => 'Koppiku',
                'type' => 'input',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            1 => 
            array (
                'id' => 2,
                'code' => 'SS002',
                'name' => 'URL',
                'value' => 'https://koppiku.com',
                'type' => 'input',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            2 => 
            array (
                'id' => 3,
                'code' => 'SS003',
                'name' => 'Email',
                'value' => 'admin@koppiku.com',
                'type' => 'input',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            3 => 
            array (
                'id' => 4,
                'code' => 'SS004',
                'name' => 'Logo',
                'value' => '',
                'type' => 'input',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            4 => 
            array (
                'id' => 5,
                'code' => 'SS005',
                'name' => 'Address',
                'value' => '',
                'type' => 'input',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            5 => 
            array (
                'id' => 6,
                'code' => 'SS006',
                'name' => 'GST Tax',
                'value' => '0.06',
                'type' => 'input',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
        ));
        
        
    }
}