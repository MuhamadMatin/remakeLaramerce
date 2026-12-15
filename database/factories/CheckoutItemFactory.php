<?php
namespace Database\Factories;

use App\Models\Checkout;
use App\Models\CheckoutItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CheckoutItem>
 */
class CheckoutItemFactory extends Factory
{
  protected $model = CheckoutItem::class;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $now        = date('Y-m-d H:i:s');
    $qty        = mt_rand(1, 3);
    $price_unit = mt_rand(20, 400) * 1000;

    return [
      'id_checkout_item'   => Str::orderedUuid()->toString(),
      'checkout_id'        => fn () => Checkout::inRandomOrder()->value('id_checkout') ?? Checkout::factory(),
      'product_variant_id' => fn () => ProductVariant::inRandomOrder()->value('id_product_variant') ?? ProductVariant::factory(),
      'product_id'         => fn (array $attributes) => ProductVariant::where('id_product_variant', $attributes['product_variant_id'])->value('product_id'),
      'store_id'           => fn (array $attributes) => ProductVariant::with('product:id_product,store_id')
        ->where('id_product_variant', $attributes['product_variant_id'])
        ->first()
        ?->product
        ?->store_id,
      'product_name'       => fn (array $attributes) => ProductVariant::with('product:id_product,name')
        ->where('id_product_variant', $attributes['product_variant_id'])
        ->first()
        ?->product
        ?->name ?? 'Sample Product',
      'variant_name'       => fn (array $attributes) => ProductVariant::where('id_product_variant', $attributes['product_variant_id'])->value('name'),
      'color'              => fn (array $attributes) => ProductVariant::where('id_product_variant', $attributes['product_variant_id'])->value('color'),
      'size'               => fn (array $attributes) => ProductVariant::where('id_product_variant', $attributes['product_variant_id'])->value('size'),
      'sku'                => fn (array $attributes) => ProductVariant::where('id_product_variant', $attributes['product_variant_id'])->value('sku'),
      'image_path'         => fn (array $attributes) => ProductVariant::with('primary_image:id_product_image,product_variant_id,image_path')
        ->where('id_product_variant', $attributes['product_variant_id'])
        ->first()
        ?->primary_image
        ?->image_path,
      'qty'                => $qty,
      'price_unit'         => $price_unit,
      'discount_unit'      => 0,
      'final_price_unit'   => $price_unit,
      'subtotal'           => $price_unit * $qty,
      'created_at'         => $now,
      'updated_at'         => $now,
      'created_by'         => 'seeder',
      'updated_by'         => 'seeder',
    ];
  }
}
