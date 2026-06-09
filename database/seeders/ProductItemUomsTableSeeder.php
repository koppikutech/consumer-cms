<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ProductItemUom;
use App\Models\ProductItem;

class ProductItemUomsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productItem = ProductItem::first();

        ProductItemUom::create([
            'product_item_id' => $productItem->id,
            'uom_code' => 'pcs',
            'description' => 'Piece',
            'conversion_rate' => 1,
        ]);
    }
}
