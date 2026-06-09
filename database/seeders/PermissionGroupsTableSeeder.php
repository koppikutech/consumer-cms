<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;

class PermissionGroupsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('permission_groups')->delete();
        
        \DB::table('permission_groups')->insert(array (
            0 => 
            array (
                'id' => 1,
                'name' => 'Roles',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            1 => 
            array (
                'id' => 2,
                'name' => 'Permissions',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            2 => 
            array (
                'id' => 3,
                'name' => 'Permission Groups',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            3 => 
            array (
                'id' => 4,
                'name' => 'Users',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            4 => 
            array (
                'id' => 5,
                'name' => 'System Settings',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),

            5 => 
            array (
                'id' => 6,
                'name' => 'Discounts',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            6 => 
            array (
                'id' => 7,
                'name' => 'Currencies',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            7 => 
            array (
                'id' => 8,
                'name' => 'Locations',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            8 => 
            array (
                'id' => 9,
                'name' => 'Customers',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            9 => 
            array (
                'id' => 10,
                'name' => 'POS Devices',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            10 => 
            array (
                'id' => 11,
                'name' => 'Product Items',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            11 => 
            array (
                'id' => 12,
                'name' => 'Menu Sets',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            12 => 
            array (
                'id' => 13,
                'name' => 'Menu Items',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            13 => 
            array (
                'id' => 14,
                'name' => 'Menu Categories',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            14 => 
            array (
                'id' => 15,
                'name' => 'Modifier Groups',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            15 => 
            array (
                'id' => 16,
                'name' => 'Modifiers',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            16 => 
            array (
                'id' => 17,
                'name' => 'Sub Modifier Groups',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            17 => 
            array (
                'id' => 18,
                'name' => 'Sub Modifiers',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            18 => 
            array (
                'id' => 19,
                'name' => 'UOMs',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            19 => 
            array (
                'id' => 20,
                'name' => 'BannerImages',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            20 => 
            array (
                'id' => 21,
                'name' => 'Transactions',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            21 => 
            array (
                'id' => 22,
                'name' => 'Voucher Types',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            22 => 
            array (
                'id' => 23,
                'name' => 'Vouchers',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),
            23 => 
            array (
                'id' => 24,
                'name' => 'AdvocadoVouchers',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
                'deleted_at' => NULL,
            ),


        ));
        
        
    }
}