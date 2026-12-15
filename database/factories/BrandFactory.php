<?php

namespace Database\Factories;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
  protected $model = Brand::class;

  protected static int $sequence = 0;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    static::$sequence++;
    $now   = date('Y-m-d H:i:s');
    $name  = 'Brand ' . static::$sequence;
    $tag   = getmypid() . '-' . static::$sequence . '-' . strtolower(Str::random(3));
    $logos = [
      'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=400&q=80',
      'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=400&q=80',
      'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=400&q=80',
      'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=400&q=80',
      'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=400&q=80',
    ];

    return [
      'id_brand'    => Str::orderedUuid()->toString(),
      'name'        => $name,
      'slug'        => Str::slug($name) . '-' . $tag,
      'image_path'  => $logos[array_rand($logos)],
      'description' => "Official merchant brand {$name} offering curated quality products.",
      'created_at'  => $now,
      'updated_at'  => $now,
      'created_by'  => 'seeder',
      'updated_by'  => 'seeder',
    ];
  }
}
