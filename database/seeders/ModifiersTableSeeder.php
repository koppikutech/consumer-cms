<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Modifier;
use App\Models\ModifierGroup;

class ModifiersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modifierGroup = ModifierGroup::first();

        Modifier::create([
            'modifier_group_id' => $modifierGroup->id,
            'name' => 'Large',
            'price_adjustment' => 1.50,
            'status' => 'A',
            'min_selection' => 1,
            'max_selection' => 2,
            'thumbnail' => asset('public/coffee.jpg'), 
            'sequence_number' => 1,
        ]);

        Modifier::create([
            'modifier_group_id' => $modifierGroup->id,
            'name' => 'Small',
            'price_adjustment' => -0.50,
            'status' => 'A',
            'min_selection' => 2,
            'max_selection' => 4,
            'thumbnail' => asset('public/coffee.jpg'), 
            'sequence_number' => 2,
        ]);
    }
}
