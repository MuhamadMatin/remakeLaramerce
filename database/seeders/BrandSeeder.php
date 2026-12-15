<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $img_laptop_1 = 'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=400&q=80';
    $img_laptop_2 = 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=400&q=80';
    $img_laptop_3 = 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=400&q=80';
    $img_phone_1  = 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=400&q=80';
    $img_phone_2  = 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=400&q=80';

    $brands = [
      ['name' => 'Apple', 'slug' => 'apple', 'image_path' => $img_laptop_1, 'description' => 'Consumer technology leader behind iPhone, MacBook, iPad, and mobile accessories.'],
      ['name' => 'Samsung', 'slug' => 'samsung', 'image_path' => $img_phone_1, 'description' => 'Global leader in Galaxy smartphones, Z Fold/Flip foldables, and Galaxy Book laptops.'],
      ['name' => 'Xiaomi', 'slug' => 'xiaomi', 'image_path' => $img_phone_2, 'description' => 'Flagship and value smartphones, Xiaomi Pad tablets, and Xiaomi Book laptops.'],
      ['name' => 'OPPO', 'slug' => 'oppo', 'image_path' => $img_phone_1, 'description' => 'Camera-centric smartphones, Find N foldable phones, and SuperVOOC fast charging.'],
      ['name' => 'Vivo', 'slug' => 'vivo', 'image_path' => $img_phone_2, 'description' => 'Imaging flagship smartphones across X-Series, V-Series, and mobile accessories.'],
      ['name' => 'Asus', 'slug' => 'asus', 'image_path' => $img_laptop_2, 'description' => 'Zenbook ultrabooks, Vivobook notebooks, ROG gaming laptops, and ROG Phone.'],
      ['name' => 'Lenovo', 'slug' => 'lenovo', 'image_path' => $img_laptop_1, 'description' => 'ThinkPad business laptops, Yoga convertibles, IdeaPad, and Legion gaming laptops.'],
      ['name' => 'HP', 'slug' => 'hp', 'image_path' => $img_laptop_3, 'description' => 'Spectre and Envy ultrabooks, Pavilion notebooks, and OMEN gaming laptops.'],
      ['name' => 'Dell', 'slug' => 'dell', 'image_path' => $img_laptop_2, 'description' => 'XPS ultrabooks, Inspiron and Latitude laptops, and Alienware gaming systems.'],
      ['name' => 'Acer', 'slug' => 'acer', 'image_path' => $img_laptop_3, 'description' => 'Swift ultrabooks, Aspire notebooks, Nitro and Predator gaming laptops.'],
    ];

    foreach ($brands as $brand) {
      Brand::factory()->create($brand);
    }
  }
}
