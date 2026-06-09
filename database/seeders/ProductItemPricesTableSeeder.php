<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ProductItemPrice;
use App\Models\ProductItem;
use App\Models\Uom;

class ProductItemPricesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productItem = ProductItem::first();
        $uom = Uom::first();

        ProductItemPrice::create([
            'product_item_id' => $productItem->id,
            'uom_id' => $uom->id,
            'price' => 5.00,
        ]);
    }
}
