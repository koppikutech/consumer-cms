<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->call(UsersTableSeeder::class);
        $this->call(RolesTableSeeder::class);
        $this->call(PermissionsTableSeeder::class);
        $this->call(PermissionGroupsTableSeeder::class);
        $this->call(UserHasRolesTableSeeder::class);
        $this->call(RoleHasPermissionsTableSeeder::class);
        $this->call(SystemSettingsTableSeeder::class);

        // Zeoniq seeders
        $this->call([
            CurrencySeeder::class,
            UomsTableSeeder::class,
            BannerImagesTableSeeder::class,
            // LocationSeeder::class,
            // MenuSetsTableSeeder::class,
            // ServiceHoursTableSeeder::class,
            // ServicePeriodsTableSeeder::class,
            // ProductItemsTableSeeder::class,
            // ProductItemPricesTableSeeder::class,
            // ProductItemUomsTableSeeder::class,
            // ProductItemImagesTableSeeder::class,
            // MenuItemsTableSeeder::class,
            // MenuCategoriesTableSeeder::class,
            // ModifierGroupsTableSeeder::class,
            // ModifiersTableSeeder::class,
            // SubModifierGroupAndSubModifierSeeder::class,
        ]);

        $this->call(TestCustomersSeeder::class);
        $this->call(RoomServiceSeeder::class);
    }
}
