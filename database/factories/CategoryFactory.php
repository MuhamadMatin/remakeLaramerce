<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
  protected $model = Category::class;

  protected static int $sequence = 0;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    static::$sequence++;
    $now  = date('Y-m-d H:i:s');
    $name = 'Category ' . static::$sequence;
    $tag  = getmypid() . '-' . static::$sequence . '-' . strtolower(Str::random(3));

    return [
      'id_category' => Str::orderedUuid()->toString(),
      'name'        => $name,
      'slug'        => Str::slug($name) . '-' . $tag,
      'description' => "Curated catalog items in {$name}.",
      'created_at'  => $now,
      'updated_at'  => $now,
      'created_by'  => 'seeder',
      'updated_by'  => 'seeder',
    ];
  }
}
