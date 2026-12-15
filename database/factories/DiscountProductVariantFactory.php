<?php
namespace Database\Factories;

use App\Models\DiscountProductVariant;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DiscountProductVariant>
 */
class DiscountProductVariantFactory extends Factory
{
  protected $model = DiscountProductVariant::class;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $now = date('Y-m-d H:i:s');

    return [
      'id_discount_product_variant' => Str::orderedUuid()->toString(),
      'product_discount_id'         => fn()         => ProductDiscount::inRandomOrder()->value('id_product_discount') ?? ProductDiscount::factory(),
      'product_variant_id'          => fn()          => ProductVariant::inRandomOrder()->value('id_product_variant') ?? ProductVariant::factory(),
      'created_at'                  => $now,
      'updated_at'                  => $now,
      'created_by'                  => 'seeder',
      'updated_by'                  => 'seeder',
    ];
  }
}
