<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\BannerImage;

class BannerImagesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        BannerImage::create([
            'name' => 'Fizz n\' Refreshing!',
            'content' => 'Get ready to soak up the sun and sip the fun with Koppiku\'s Fizz n\' Refreshing Series! The ultimate thirst quenchers - Pineapple Fizz and Mango Fizz ',
            'slug' => 'fizz-n-refreshing',
            'banner_image' => 'https://koppiku-bzkyqn-ap-southeast-1.s3.ap-southeast-1.amazonaws.com/bannerimage_images/App-PromoBanner-02copy-1740719179.png',
            'file' => 'https://koppiku-bzkyqn-ap-southeast-1.s3.ap-southeast-1.amazonaws.com/bannerimage_files/andlogo-1740623993.png',
            'is_new' => 0,
            'footer_note' => 'Get your Fizz!',
            'product_id' => 144,
            'order_number' => 1
        ]);

        BannerImage::create([
            'name' => 'Macam Dulu2',
            'content' => 'Sipping on memories, with a twist! From Pandan Coconut & Bandung Latte to the good ol’ yummy Chocolate Coconut, these drinks take us straight back to rasa #macamdululu ✨ What’s your fav nostalgia drink? Let us know in the comments below!#KoppikuMacamDuluDulu #ourcoffeeyourway #fefeelingnostalgic',
            'slug' => 'macam-dulu2',
            'banner_image' => 'https://koppiku-bzkyqn-ap-southeast-1.s3.ap-southeast-1.amazonaws.com/bannerimage_images/App-PromoBanner-01copy-1740719150.png',
            'file' => 'https://koppiku-bzkyqn-ap-southeast-1.s3.ap-southeast-1.amazonaws.com/bannerimage_files/coffee-cup-1740623147.png',
            'is_new' => 0,
            'footer_note' => 'Ayoh!',
            'product_id' => 144,
            'order_number' => 2
        ]);

        BannerImage::create([
            'name' => 'Buy 2 Free 1',
            'content' => 'hmm..',
            'slug' => 'buy-2-free-1',
            'banner_image' => 'https://koppiku-bzkyqn-ap-southeast-1.s3.ap-southeast-1.amazonaws.com/bannerimage_images/App-PromoBanner-03copy-1740719164.png',
            'file' => null,
            'is_new' => 0,
            'footer_note' => 'test',
            'product_id' => 144,
            'order_number' => 3
        ]);
    }
}
