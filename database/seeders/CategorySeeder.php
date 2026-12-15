<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $categories = [
      ['name' => 'Smartphones', 'slug' => 'smartphones', 'description' => 'Flagship, mid-range, gaming, and 5G smartphones.'],
      ['name' => 'Foldable Smartphones', 'slug' => 'foldable-smartphones', 'description' => 'Flip and book-style foldable smartphones.'],
      ['name' => 'Laptops & Ultrabooks', 'slug' => 'laptops-ultrabooks', 'description' => 'Ultrabooks, business laptops, student notebooks, and 2-in-1 convertibles.'],
      ['name' => 'Gaming Laptops', 'slug' => 'gaming-laptops', 'description' => 'High-refresh gaming laptops and mobile creator workstations.'],
      ['name' => 'Tablets', 'slug' => 'tablets', 'description' => 'Productivity tablets, stylus tablets, and entertainment slates.'],
      ['name' => 'Chargers & Cables', 'slug' => 'chargers-cables', 'description' => 'GaN fast chargers, USB-C cables, power banks, and wireless chargers.'],
      ['name' => 'Audio & Earbuds', 'slug' => 'audio-earbuds', 'description' => 'True wireless earbuds, ANC headphones, and mobile audio gear.'],
      ['name' => 'Laptop & Phone Accessories', 'slug' => 'laptop-phone-accessories', 'description' => 'Laptop sleeves, USB-C hubs, phone cases, cooling pads, and stands.'],
    ];

    foreach ($categories as $category) {
      Category::factory()->create($category);
    }
  }
}
