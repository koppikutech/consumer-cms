<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\MenuItem;
use App\Models\MenuSet;
use App\Models\ProductItem;

class MenuItemsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menuSet = MenuSet::first();
        $productItem = ProductItem::first();

        MenuItem::create([
            'menu_set_id' => $menuSet->id,
            'product_item_id' => $productItem->id,
            'status' => 'A',
            'base_price' => 10.00,
            'sequence_number' => 1, 
            'thumbnail' => asset('public/coffee.jpg'), 
        ]);
    }
}
