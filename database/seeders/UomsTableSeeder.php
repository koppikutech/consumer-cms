<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\UOM;

class UomsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        UOM::create(['code' => 'pcs', 'name' => 'Piece']);
        UOM::create(['code' => 'kg', 'name' => 'Kilogram']);
        UOM::create(['code' => 'l', 'name' => 'Liter']);
    }
}
