<?php

namespace Database\Factories;

use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
  protected $model = ProductImage::class;

  protected static int $sequence = 0;

  protected const SAMPLE_IMAGES = [
    'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=800&q=80',
    'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=800&q=80',
    'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=800&q=80',
    'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=800&q=80',
    'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=800&q=80',
    'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&q=80',
    'https://images.unsplash.com/photo-1583394838336-acd977736f90?w=800&q=80',
    'https://images.unsplash.com/photo-1615663245857-ac93bb7c39e7?w=800&q=80',
    'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=800&q=80',
  ];

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    static::$sequence++;
    $now = date('Y-m-d H:i:s');

    return [
      'id_product_image'   => Str::orderedUuid()->toString(),
      'image_path'         => self::SAMPLE_IMAGES[static::$sequence % count(self::SAMPLE_IMAGES)],
      'is_primary'         => 0,
      'product_variant_id' => fn () => ProductVariant::inRandomOrder()->value('id_product_variant') ?? ProductVariant::factory(),
      'created_at'         => $now,
      'updated_at'         => $now,
      'created_by'         => 'seeder',
      'updated_by'         => 'seeder',
    ];
  }
}
