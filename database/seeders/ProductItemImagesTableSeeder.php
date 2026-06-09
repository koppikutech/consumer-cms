<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ProductItemImage;
use App\Models\ProductItem;

class ProductItemImagesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productItem = ProductItem::first();

        ProductItemImage::create([
            'product_item_id' => $productItem->id,
            'image_url' => 'https://example.com/image.jpg',
        ]);
    }
}
