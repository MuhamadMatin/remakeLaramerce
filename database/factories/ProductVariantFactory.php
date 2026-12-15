<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
  protected $model = ProductVariant::class;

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

    $colors = [
      ['Midnight Black', 'midnight-black'],
      ['Pearl White', 'pearl-white'],
      ['Ocean Blue', 'ocean-blue'],
      ['Space Gray', 'space-gray'],
      ['Forest Green', 'forest-green'],
      ['Sunset Orange', 'sunset-orange'],
      ['Rose Gold', 'rose-gold'],
      ['Graphite Silver', 'graphite-silver'],
    ];
    $sizes = [
      ['8GB / 128GB', '8gb-128gb'],
      ['8GB / 256GB', '8gb-256gb'],
      ['12GB / 256GB', '12gb-256gb'],
      ['12GB / 512GB', '12gb-512gb'],
      ['16GB / 512GB', '16gb-512gb'],
      ['16GB / 1TB', '16gb-1tb'],
      ['32GB / 1TB', '32gb-1tb'],
      ['32GB / 2TB', '32gb-2tb'],
    ];

    $color = $colors[array_rand($colors)];
    $size  = $sizes[array_rand($sizes)];
    $tag   = getmypid() . '-' . $seq . '-' . strtolower(Str::random(3));

    return [
      'id_product_variant' => Str::orderedUuid()->toString(),
      'name'               => "{$color[0]} / {$size[0]}",
      'slug'               => "var-{$color[1]}-{$size[1]}-{$tag}",
      'description'        => "Specification: Color {$color[0]}, Size {$size[0]}. Durable daily grade.",
      'is_variant_active'  => ($seq % 20 !== 0) ? 1 : 0,
      'sku'                => 'SKU-' . strtoupper(dechex(getmypid())) . '-' . str_pad((string) $seq, 7, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(3)),
      'weight'             => rand(150, 2500),
      'stock'              => rand(10, 100),
      'price'              => rand(25, 750) * 1000,
      'color'              => $color[0],
      'size'               => $size[0],
      'product_id'         => fn () => Product::inRandomOrder()->value('id_product') ?? Product::factory(),
      'created_at'         => $now,
      'updated_at'         => $now,
      'created_by'         => 'seeder',
      'updated_by'         => 'seeder',
    ];
  }
}
