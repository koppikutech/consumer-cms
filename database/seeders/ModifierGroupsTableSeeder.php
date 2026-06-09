<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ModifierGroup;
use App\Models\MenuItem;

class ModifierGroupsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menuItem = MenuItem::first();

        ModifierGroup::create([
            'menu_item_id' => $menuItem->id,
            'name' => 'Size',
            'status' => 'A',
            'min_selection' => 1,
            'max_selection' => 3,
            'sequence_number' => 1, 
        ]);
    }
}
