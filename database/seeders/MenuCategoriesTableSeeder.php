<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\MenuCategory;
use App\Models\MenuSet;


class MenuCategoriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menuSet = MenuSet::first();

        MenuCategory::create([
            'menu_set_id' => $menuSet->id,
            'code' => 'B001',
            'title' => 'Beverages',
            'sequence_number' => 1,
            'status' => 'A',
        ]);
    }
}
