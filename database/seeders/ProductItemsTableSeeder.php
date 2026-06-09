<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ProductItem;

class ProductItemsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ProductItem::create([
            'zeoniq_item_id' => '123',
            'code' => 'P001',
            'name' => 'Coffee',
            'description' => 'Freshly brewed coffee.',
            'status' => 'A',
        ]);

        ProductItem::create([
            'zeoniq_item_id' => '124',
            'code' => 'P002',
            'name' => 'Tea',
            'description' => 'Organic green tea.',
            'status' => 'A',
        ]);
    }
}
