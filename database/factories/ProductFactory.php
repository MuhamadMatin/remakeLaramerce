<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
  protected $model = Product::class;

  protected static int $sequence = 0;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    static::$sequence++;
    $seq = static::$sequence;
    $now = date('Y-m-d H:i:s');

    $adjectives = [
      ['Pro', 'pro'], ['Ultra', 'ultra'], ['Smart', 'smart'], ['Prime', 'prime'],
      ['Elite', 'elite'], ['Air', 'air'], ['Max', 'max'], ['Neo', 'neo'],
      ['Classic', 'classic'], ['Urban', 'urban'], ['Active', 'active'], ['Core', 'core'],
      ['Studio', 'studio'], ['Flex', 'flex'], ['Aero', 'aero'], ['Apex', 'apex'],
      ['Nova', 'nova'], ['Pulse', 'pulse'], ['Vibe', 'vibe'], ['Zen', 'zen'],
      ['Luxe', 'luxe'], ['Swift', 'swift'], ['Edge', 'edge'], ['Pure', 'pure'],
      ['Fusion', 'fusion'], ['Dynamic', 'dynamic'], ['Essential', 'essential'], ['Signature', 'signature'],
      ['Compact', 'compact'], ['Turbo', 'turbo'],
    ];
    $nouns = [
      ['Smartphone', 'smartphone'], ['Foldable Phone', 'foldable-phone'], ['Gaming Phone', 'gaming-phone'],
      ['Laptop', 'laptop'], ['Ultrabook', 'ultrabook'], ['Gaming Laptop', 'gaming-laptop'],
      ['Creator Laptop', 'creator-laptop'], ['2-in-1 Laptop', '2-in-1-laptop'], ['Tablet', 'tablet'],
      ['Pro Tablet', 'pro-tablet'], ['GaN Charger', 'gan-charger'], ['Power Bank', 'power-bank'],
      ['Wireless Charger', 'wireless-charger'], ['USB-C Hub', 'usb-c-hub'], ['Wireless Earbuds', 'wireless-earbuds'],
      ['ANC Headphones', 'anc-headphones'], ['Laptop Stand', 'laptop-stand'], ['Laptop Sleeve', 'laptop-sleeve'],
      ['Cooling Pad', 'cooling-pad'], ['Smartwatch', 'smartwatch'],
    ];
    $descriptions = [
      'Engineered with durable materials for everyday reliability, modern ergonomics, and long-lasting performance.',
      'Minimalist design built for comfort and versatility, carefully inspected to meet strict quality standards.',
      'Lightweight, responsive, and crafted with precision finishing suitable for work, travel, or leisure.',
      'High-efficiency construction combining contemporary styling with dependable daily functionality.',
      'Designed for smooth usability and clean aesthetics, backed by verified merchant quality assurance.',
    ];

    $adj  = $adjectives[array_rand($adjectives)];
    $noun = $nouns[array_rand($nouns)];
    $tag  = getmypid() . '-' . $seq . '-' . strtolower(Str::random(3));

    return [
      'id_product'  => Str::orderedUuid()->toString(),
      'name'        => "{$adj[0]} {$noun[0]} {$seq}",
      'slug'        => "{$adj[1]}-{$noun[1]}-{$tag}",
      'is_active'   => ($seq % 20 !== 0) ? 1 : 0,
      'is_featured' => ($seq % 4 === 0) ? 1 : 0,
      'description' => $descriptions[array_rand($descriptions)],
      'brand_id'    => fn () => Brand::inRandomOrder()->value('id_brand') ?? Brand::factory(),
      'category_id' => fn () => Category::inRandomOrder()->value('id_category') ?? Category::factory(),
      'store_id'    => fn () => Store::inRandomOrder()->value('id_store') ?? Store::factory(),
      'created_at'  => $now,
      'updated_at'  => $now,
      'created_by'  => 'seeder',
      'updated_by'  => 'seeder',
    ];
  }
}
