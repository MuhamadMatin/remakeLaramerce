<?php
namespace Database\Seeders;

use App\Models\DiscountProductVariant;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DiscountProductVariantSeeder extends Seeder
{
  public const MIN_TOTAL = 8000;
  public const CHUNK     = 1000;

  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $started_at = microtime(true);

    if (! ProductDiscount::exists()) {
      $this->call(ProductDiscountSeeder::class);
    }

    if (! ProductVariant::exists()) {
      $this->call(ProductVariantSeeder::class);
    }

    DB::disableQueryLog();

    $existing_count = DiscountProductVariant::withTrashed()->count();
    if ($existing_count >= self::MIN_TOTAL) {
      $elapsed = round(microtime(true) - $started_at, 2);
      if ($this->command) {
        $this->command->info(sprintf('DiscountProductVariantSeeder: already has %d rows in %.2fs.', $existing_count, $elapsed));
      }
      return;
    }

    $discounts = DB::table('product_discounts')
      ->whereNull('deleted_at')
      ->select('id_product_discount', 'store_id')
      ->get();

    $existing_pairs = [];
    $mapped_count   = [];
    foreach (DB::table('discount_product_variants')->select('product_discount_id', 'product_variant_id')->get() as $row) {
      $existing_pairs["{$row->product_discount_id}:{$row->product_variant_id}"] = true;
      $mapped_count[$row->product_discount_id]                                 = ($mapped_count[$row->product_discount_id] ?? 0) + 1;
    }

    // Ambil produk per store secara batch agar cepat pada ratusan ribu produk
    $store_ids = $discounts->pluck('store_id')->filter()->unique()->values()->all();
    $products_by_store = [];
    $all_product_ids   = [];

    foreach (array_chunk($store_ids, 100) as $store_chunk) {
      $store_products = DB::table('products')
        ->whereNull('deleted_at')
        ->whereIn('store_id', $store_chunk)
        ->select('id_product', 'store_id')
        ->get();

      foreach ($store_products as $product) {
        if (($products_by_store[$product->store_id] ?? null) === null) {
          $products_by_store[$product->store_id] = [];
        }
        if (count($products_by_store[$product->store_id]) < 6) {
          $products_by_store[$product->store_id][] = $product->id_product;
          $all_product_ids[]                       = $product->id_product;
        }
      }
    }

    $variants_by_product = [];
    foreach (array_chunk(array_unique($all_product_ids), 500) as $product_chunk) {
      $variants = DB::table('product_variants')
        ->whereNull('deleted_at')
        ->whereIn('product_id', $product_chunk)
        ->select('id_product_variant', 'product_id')
        ->get();

      foreach ($variants as $variant) {
        $variants_by_product[$variant->product_id][] = $variant->id_product_variant;
      }
    }

    $variants_by_store = [];
    foreach ($products_by_store as $store_id => $product_ids) {
      $store_variants = [];
      foreach ($product_ids as $product_id) {
        foreach ($variants_by_product[$product_id] ?? [] as $variant_id) {
          $store_variants[] = $variant_id;
          if (count($store_variants) >= 12) {
            break 2;
          }
        }
      }
      if (! empty($store_variants)) {
        $variants_by_store[$store_id] = $store_variants;
      }
    }

    $platform_variants = DB::table('product_variants')
      ->whereNull('deleted_at')
      ->where('is_variant_active', 1)
      ->limit(3000)
      ->pluck('id_product_variant')
      ->all();
    $platform_count  = count($platform_variants);
    $platform_cursor = 0;

    $now  = date('Y-m-d H:i:s');
    $rows = [];

    // Bobot jumlah varian per diskon (1-6)
    $slot_pool = [1, 2, 2, 3, 3, 3, 4, 4, 5, 6];

    foreach ($discounts as $discount) {
      if (isset($mapped_count[$discount->id_product_discount])) {
        continue;
      }

      $target_slots = $slot_pool[mt_rand(0, count($slot_pool) - 1)];
      $candidates   = $discount->store_id !== null
        ? ($variants_by_store[$discount->store_id] ?? [])
        : [];

      if (empty($candidates) && $platform_count > 0) {
        for ($k = 0; $k < $target_slots; $k++) {
          $candidates[] = $platform_variants[$platform_cursor % $platform_count];
          $platform_cursor++;
        }
      }

      $selected = array_slice(array_values(array_unique($candidates)), 0, $target_slots);
      foreach ($selected as $variant_id) {
        $pair_key = "{$discount->id_product_discount}:{$variant_id}";
        if (isset($existing_pairs[$pair_key])) {
          continue;
        }
        $existing_pairs[$pair_key] = true;

        $rows[] = [
          'id_discount_product_variant' => Str::orderedUuid()->toString(),
          'product_discount_id'         => $discount->id_product_discount,
          'product_variant_id'          => $variant_id,
          'created_at'                  => $now,
          'updated_at'                  => $now,
          'created_by'                  => 'seeder',
          'updated_by'                  => 'seeder',
        ];
      }
    }

    // Pastikan total mencapai MIN_TOTAL (aman di atas batas minimum 5.000)
    $discount_list  = $discounts->values()->all();
    $discount_total = count($discount_list);
    $guard          = 0;

    while (($existing_count + count($rows)) < self::MIN_TOTAL && $discount_total > 0 && $platform_count > 0 && $guard < 50000) {
      $guard++;
      $discount   = $discount_list[$guard % $discount_total];
      $pool       = ($discount->store_id !== null && ! empty($variants_by_store[$discount->store_id]))
        ? $variants_by_store[$discount->store_id]
        : $platform_variants;
      $variant_id = $pool[mt_rand(0, count($pool) - 1)];
      $pair_key   = "{$discount->id_product_discount}:{$variant_id}";

      if (isset($existing_pairs[$pair_key])) {
        continue;
      }
      $existing_pairs[$pair_key] = true;

      $rows[] = [
        'id_discount_product_variant' => Str::orderedUuid()->toString(),
        'product_discount_id'         => $discount->id_product_discount,
        'product_variant_id'          => $variant_id,
        'created_at'                  => $now,
        'updated_at'                  => $now,
        'created_by'                  => 'seeder',
        'updated_by'                  => 'seeder',
      ];
    }

    if (! empty($rows)) {
      DB::transaction(function () use ($rows) {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
          DB::table('discount_product_variants')->insert($chunk);
        }
      });
    }

    $elapsed = round(microtime(true) - $started_at, 2);
    if ($this->command) {
      $this->command->info(sprintf('DiscountProductVariantSeeder: inserted %d rows (total: %d) in %.2fs.', count($rows), DiscountProductVariant::count(), $elapsed));
    }
  }
}
