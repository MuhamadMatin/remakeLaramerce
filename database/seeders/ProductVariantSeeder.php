<?php
namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductVariantSeeder extends Seeder
{
  /**
   * Jalankan 1 worker paralel untuk membuat 1 varian per produk pada irisan offset.
   */
  public static function seed_worker(int $offset, int $limit): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $chunk       = 2000;
    $product_ids = Product::orderBy('id_product')
      ->skip($offset)->take($limit)
      ->pluck('id_product')->all();

    try {
      foreach (array_chunk($product_ids, 20000) as $tx_group) {
        DB::transaction(function () use ($chunk, $tx_group) {
          foreach (array_chunk($tx_group, $chunk) as $chunk_id) {
            $rows = [];
            foreach ($chunk_id as $product_id) {
              $rows[] = ProductVariant::factory()->raw([
                'product_id' => $product_id,
              ]);
            }

            DB::table('product_variants')->insert($rows);
          }
        });
      }
    } finally {
      Schema::enableForeignKeyConstraints();
    }
  }

  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    if (! Product::exists()) {
      $this->call(ProductSeeder::class);
    }

    $variant_per_product = 3;
    $workers             = 8;
    $total_products      = Product::count();
    $base                = intdiv($total_products, $workers);
    $remainder           = $total_products % $workers;

    for ($slot = 1; $slot <= $variant_per_product; $slot++) {
      $offset = 0;
      $tasks  = [];

      for ($w = 0; $w < $workers; $w++) {
        $limit = $base + ($w < $remainder ? 1 : 0);
        if ($limit > 0) {
          $worker_offset  = $offset;
          $tasks[]        = static fn() => ProductVariantSeeder::seed_worker($worker_offset, $limit);
          $offset        += $limit;
        }
      }

      Concurrency::run($tasks, 3600);
    }
  }
}
