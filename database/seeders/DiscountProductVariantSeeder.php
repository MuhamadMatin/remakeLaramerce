<?php
namespace Database\Seeders;

use App\Models\DiscountProductVariant;
use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DiscountProductVariantSeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    if (! ProductDiscount::exists()) {
      $this->call(ProductDiscountSeeder::class);
    }

    if (! ProductVariant::exists()) {
      $this->call(ProductVariantSeeder::class);
    }

    DB::disableQueryLog();

    $chunk     = 1000;
    $factory   = DiscountProductVariant::factory();
    $discounts = ProductDiscount::select('id_product_discount', 'store_id')->get();
    $store_ids = $discounts->pluck('store_id')->filter()->unique()->values()->all();

    $variants_by_store = [];
    foreach ($store_ids as $store_id) {
      $store_product_ids = Product::where('store_id', $store_id)
        ->limit(5)->pluck('id_product')->all();

      if (! empty($store_product_ids)) {
        $variants_by_store[$store_id] = ProductVariant::whereIn('product_id', $store_product_ids)
          ->limit(5)->pluck('id_product_variant')->all();
      }
    }

    $platform_variants = ProductVariant::limit(500)->pluck('id_product_variant')->all();
    $platform_count    = count($platform_variants);
    $platform_cursor   = 0;
    $rows              = [];

    foreach ($discounts as $discount) {
      if ($discount->store_id === null) {
        $selected = [];
        for ($k = 0; $k < 5 && $platform_count > 0; $k++) {
          $selected[] = $platform_variants[$platform_cursor % $platform_count];
          $platform_cursor++;
        }
      } else {
        $selected = $variants_by_store[$discount->store_id] ?? [];
      }

      foreach (array_unique($selected) as $variant_id) {
        $rows[] = $factory->raw([
          'product_discount_id' => $discount->id_product_discount,
          'product_variant_id'  => $variant_id,
        ]);

        if (count($rows) >= $chunk) {
          DB::table('discount_product_variants')->insert($rows);
          $rows = [];
        }
      }
    }

    if (! empty($rows)) {
      DB::table('discount_product_variants')->insert($rows);
    }
  }
}
