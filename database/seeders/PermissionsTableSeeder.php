<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;

class PermissionsTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('permissions')->delete();
        
        \DB::table('permissions')->insert(array (
            0 => 
            array (
                'id' => 1,
                'name' => 'Create Role',
                'guard_name' => 'web',
                'permission_group_id' => 1,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            1 => 
            array (
                'id' => 2,
                'name' => 'Read Role',
                'guard_name' => 'web',
                'permission_group_id' => 1,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            2 => 
            array (
                'id' => 3,
                'name' => 'Update Role',
                'guard_name' => 'web',
                'permission_group_id' => 1,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            3 => 
            array (
                'id' => 4,
                'name' => 'Delete Role',
                'guard_name' => 'web',
                'permission_group_id' => 1,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            4 => 
            array (
                'id' => 5,
                'name' => 'Create Permission',
                'guard_name' => 'web',
                'permission_group_id' => 2,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            5 => 
            array (
                'id' => 6,
                'name' => 'Read Permission',
                'guard_name' => 'web',
                'permission_group_id' => 2,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            6 => 
            array (
                'id' => 7,
                'name' => 'Update Permission',
                'guard_name' => 'web',
                'permission_group_id' => 2,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            7 => 
            array (
                'id' => 8,
                'name' => 'Delete Permission',
                'guard_name' => 'web',
                'permission_group_id' => 2,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            8 => 
            array (
                'id' => 9,
                'name' => 'Create Permission Group',
                'guard_name' => 'web',
                'permission_group_id' => 3,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            9 => 
            array (
                'id' => 10,
                'name' => 'Read Permission Group',
                'guard_name' => 'web',
                'permission_group_id' => 3,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            10 => 
            array (
                'id' => 11,
                'name' => 'Update Permission Group',
                'guard_name' => 'web',
                'permission_group_id' => 3,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            11 => 
            array (
                'id' => 12,
                'name' => 'Delete Permission Group',
                'guard_name' => 'web',
                'permission_group_id' => 3,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            12 => 
            array (
                'id' => 13,
                'name' => 'Create User',
                'guard_name' => 'web',
                'permission_group_id' => 4,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            13 => 
            array (
                'id' => 14,
                'name' => 'Read User',
                'guard_name' => 'web',
                'permission_group_id' => 4,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            14 => 
            array (
                'id' => 15,
                'name' => 'Update User',
                'guard_name' => 'web',
                'permission_group_id' => 4,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            15 => 
            array (
                'id' => 16,
                'name' => 'Delete User',
                'guard_name' => 'web',
                'permission_group_id' => 4,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            16 => 
            array (
                'id' => 17,
                'name' => 'Create Discount',
                'guard_name' => 'web',
                'permission_group_id' => 6,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            17 => 
            array (
                'id' => 18,
                'name' => 'Read Discount',
                'guard_name' => 'web',
                'permission_group_id' => 6,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            18 => 
            array (
                'id' => 19,
                'name' => 'Update Discount',
                'guard_name' => 'web',
                'permission_group_id' => 6,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            19 => 
            array (
                'id' => 20,
                'name' => 'Delete Discount',
                'guard_name' => 'web',
                'permission_group_id' => 6,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            20 => 
            array (
                'id' => 21,
                'name' => 'Create Currency',
                'guard_name' => 'web',
                'permission_group_id' => 7,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            21 => 
            array (
                'id' => 22,
                'name' => 'Read Currency',
                'guard_name' => 'web',
                'permission_group_id' => 7,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            22 => 
            array (
                'id' => 23,
                'name' => 'Update Currency',
                'guard_name' => 'web',
                'permission_group_id' => 7,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            23 => 
            array (
                'id' => 24,
                'name' => 'Delete Currency',
                'guard_name' => 'web',
                'permission_group_id' => 7,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            24 => 
            array (
                'id' => 25,
                'name' => 'Create Location',
                'guard_name' => 'web',
                'permission_group_id' => 8,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            25 => 
            array (
                'id' => 26,
                'name' => 'Read Location',
                'guard_name' => 'web',
                'permission_group_id' => 8,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            26 => 
            array (
                'id' => 27,
                'name' => 'Update Location',
                'guard_name' => 'web',
                'permission_group_id' => 8,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            27 => 
            array (
                'id' => 28,
                'name' => 'Delete Location',
                'guard_name' => 'web',
                'permission_group_id' => 8,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            28 => 
            array (
                'id' => 29,
                'name' => 'Create Customer',
                'guard_name' => 'web',
                'permission_group_id' => 9,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            29 => 
            array (
                'id' => 30,
                'name' => 'Read Customer',
                'guard_name' => 'web',
                'permission_group_id' => 9,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            30 => 
            array (
                'id' => 31,
                'name' => 'Update Customer',
                'guard_name' => 'web',
                'permission_group_id' => 9,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            31 => 
            array (
                'id' => 32,
                'name' => 'Delete Customer',
                'guard_name' => 'web',
                'permission_group_id' => 9,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            32 => 
            array (
                'id' => 33,
                'name' => 'Create POS Device',
                'guard_name' => 'web',
                'permission_group_id' => 10,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            33 => 
            array (
                'id' => 34,
                'name' => 'Read POS Device',
                'guard_name' => 'web',
                'permission_group_id' => 10,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            34 => 
            array (
                'id' => 35,
                'name' => 'Update POS Device',
                'guard_name' => 'web',
                'permission_group_id' => 10,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            35 => 
            array (
                'id' => 36,
                'name' => 'Delete POS Device',
                'guard_name' => 'web',
                'permission_group_id' => 10,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            36 => 
            array (
                'id' => 37,
                'name' => 'Create ProductItem',
                'guard_name' => 'web',
                'permission_group_id' => 11,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            37 => 
            array (
                'id' => 38,
                'name' => 'Read ProductItem',
                'guard_name' => 'web',
                'permission_group_id' => 11,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            38 => 
            array (
                'id' => 39,
                'name' => 'Update ProductItem',
                'guard_name' => 'web',
                'permission_group_id' => 11,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            39 => 
            array (
                'id' => 40,
                'name' => 'Delete ProductItem',
                'guard_name' => 'web',
                'permission_group_id' => 11,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            40 => 
            array (
                'id' => 41,
                'name' => 'Create Menu Set',
                'guard_name' => 'web',
                'permission_group_id' => 12,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            41 => 
            array (
                'id' => 42,
                'name' => 'Read Menu Set',
                'guard_name' => 'web',
                'permission_group_id' => 12,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            42 => 
            array (
                'id' => 43,
                'name' => 'Update Menu Set',
                'guard_name' => 'web',
                'permission_group_id' => 12,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            43 => 
            array (
                'id' => 44,
                'name' => 'Delete Menu Set',
                'guard_name' => 'web',
                'permission_group_id' => 12,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            44 => 
            array (
                'id' => 45,
                'name' => 'Create Menu Item',
                'guard_name' => 'web',
                'permission_group_id' => 13,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            45 => 
            array (
                'id' => 46,
                'name' => 'Read Menu Item',
                'guard_name' => 'web',
                'permission_group_id' => 13,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            46 => 
            array (
                'id' => 47,
                'name' => 'Update Menu Item',
                'guard_name' => 'web',
                'permission_group_id' => 13,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            47 => 
            array (
                'id' => 48,
                'name' => 'Delete Menu Item',
                'guard_name' => 'web',
                'permission_group_id' => 13,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            48 => 
            array (
                'id' => 49,
                'name' => 'Create Menu Category',
                'guard_name' => 'web',
                'permission_group_id' => 14,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            49 => 
            array (
                'id' => 50,
                'name' => 'Read Menu Category',
                'guard_name' => 'web',
                'permission_group_id' => 14,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            50 => 
            array (
                'id' => 51,
                'name' => 'Update Menu Category',
                'guard_name' => 'web',
                'permission_group_id' => 14,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            51 => 
            array (
                'id' => 52,
                'name' => 'Delete Menu Category',
                'guard_name' => 'web',
                'permission_group_id' => 14,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            52 => 
            array (
                'id' => 53,
                'name' => 'Create Modifier Group',
                'guard_name' => 'web',
                'permission_group_id' => 15,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            53 => 
            array (
                'id' => 54,
                'name' => 'Read Modifier Group',
                'guard_name' => 'web',
                'permission_group_id' => 15,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            54 => 
            array (
                'id' => 55,
                'name' => 'Update Modifier Group',
                'guard_name' => 'web',
                'permission_group_id' => 15,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            55 => 
            array (
                'id' => 56,
                'name' => 'Delete Modifier Group',
                'guard_name' => 'web',
                'permission_group_id' => 15,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            56 => 
            array (
                'id' => 57,
                'name' => 'Create Modifier',
                'guard_name' => 'web',
                'permission_group_id' => 16,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            57 => 
            array (
                'id' => 58,
                'name' => 'Read Modifier',
                'guard_name' => 'web',
                'permission_group_id' => 16,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            58 => 
            array (
                'id' => 59,
                'name' => 'Update Modifier',
                'guard_name' => 'web',
                'permission_group_id' => 16,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            59 => 
            array (
                'id' => 60,
                'name' => 'Delete Modifier',
                'guard_name' => 'web',
                'permission_group_id' => 16,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),

            
            60 => 
            array (
                'id' => 61,
                'name' => 'Create Sub Modifier Group',
                'guard_name' => 'web',
                'permission_group_id' => 17,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            61 => 
            array (
                'id' => 62,
                'name' => 'Read Sub Modifier Group',
                'guard_name' => 'web',
                'permission_group_id' => 17,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            62 => 
            array (
                'id' => 63,
                'name' => 'Update Sub Modifier Group',
                'guard_name' => 'web',
                'permission_group_id' => 17,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            63 => 
            array (
                'id' => 64,
                'name' => 'Delete Sub Modifier Group',
                'guard_name' => 'web',
                'permission_group_id' => 17,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            64 => 
            array (
                'id' => 65,
                'name' => 'Create Sub Modifier',
                'guard_name' => 'web',
                'permission_group_id' => 18,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            65 => 
            array (
                'id' => 66,
                'name' => 'Read Sub Modifier',
                'guard_name' => 'web',
                'permission_group_id' => 18,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            66 => 
            array (
                'id' => 67,
                'name' => 'Update Sub Modifier',
                'guard_name' => 'web',
                'permission_group_id' => 18,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            67 => 
            array (
                'id' => 68,
                'name' => 'Delete Sub Modifier',
                'guard_name' => 'web',
                'permission_group_id' => 18,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            
            68 => 
            array (
                'id' => 69,
                'name' => 'Create UOM',
                'guard_name' => 'web',
                'permission_group_id' => 19,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            69 => 
            array (
                'id' => 70,
                'name' => 'Read UOM',
                'guard_name' => 'web',
                'permission_group_id' => 19,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            70 => 
            array (
                'id' => 71,
                'name' => 'Update UOM',
                'guard_name' => 'web',
                'permission_group_id' => 19,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            71 => 
            array (
                'id' => 72,
                'name' => 'Delete UOM',
                'guard_name' => 'web',
                'permission_group_id' => 19,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),

            72 => 
            array (
                'id' => 73,
                'name' => 'Create BannerImage',
                'guard_name' => 'web',
                'permission_group_id' => 20,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            73 => 
            array (
                'id' => 74,
                'name' => 'Read BannerImage',
                'guard_name' => 'web',
                'permission_group_id' => 20,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            74 => 
            array (
                'id' => 75,
                'name' => 'Update BannerImage',
                'guard_name' => 'web',
                'permission_group_id' => 20,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            75 => 
            array (
                'id' => 76,
                'name' => 'Delete BannerImage',
                'guard_name' => 'web',
                'permission_group_id' => 20,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            76 => 
            array (
                'id' => 77,
                'name' => 'Read Transaction',
                'guard_name' => 'web',
                'permission_group_id' => 21,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            77 => 
            array (
                'id' => 78,
                'name' => 'Read Voucher Type',
                'guard_name' => 'web',
                'permission_group_id' => 22,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            78 => 
            array (
                'id' => 79,
                'name' => 'Read Voucher',
                'guard_name' => 'web',
                'permission_group_id' => 23,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
            79 => 
            array (
                'id' => 80,
                'name' => 'Read AdvocadoVouchers',
                'guard_name' => 'web',
                'permission_group_id' => 24,
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),

            
        ));
        
        
    }
}