<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;

class UsersTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        \DB::table('users')->delete();
        
        \DB::table('users')->insert(array (
            0 => 
            array (
                'id' => 1,
                'user_name' => 'super_admin',
                'email' => 'super_admin@gmail.com',
                'password' => bcrypt('P@ssword1'),
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'contact_number' => '09278248340',
                'created_at' => '2022-07-28 00:00:00',
                'updated_at' => '2022-07-28 00:00:00',
            ),
        ));
    }
}