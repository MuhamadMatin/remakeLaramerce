<?php
namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductVariantSeeder extends Seeder
{
  /**
   * Jalankan 1 worker paralel untuk membuat beberapa varian per produk pada irisan offset.
   */
  public static function seed_worker(int $offset, int $limit, int $variant_per_product = 3): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $is_mysql    = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    $chunk       = 2000;
    $factory     = ProductVariant::factory();
    $product_ids = Product::orderBy('id_product')
      ->skip($offset)->take($limit)
      ->pluck('id_product')->all();

    if ($is_mysql) {
      DB::statement('SET UNIQUE_CHECKS = 0');
    }

    try {
      foreach (array_chunk($product_ids, 6000) as $tx_group) {
        DB::transaction(function () use ($factory, $chunk, $tx_group, $variant_per_product) {
          $rows = [];

          foreach ($tx_group as $product_id) {
            for ($slot = 1; $slot <= $variant_per_product; $slot++) {
              $rows[] = $factory->raw([
                'product_id' => $product_id,
              ]);

              if (count($rows) >= $chunk) {
                DB::table('product_variants')->insert($rows);
                $rows = [];
              }
            }
          }

          if (! empty($rows)) {
            DB::table('product_variants')->insert($rows);
          }
        });
      }
    } finally {
      if ($is_mysql) {
        DB::statement('SET UNIQUE_CHECKS = 1');
      }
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

    $is_mysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);

    // nonactive fullindex because is slowdown seeder
    if ($is_mysql) {
      Schema::table('product_variants', function (Blueprint $table) {
        if (Schema::hasIndex('product_variants', ['deleted_at', 'price', 'product_id'])) {
          $table->dropIndex(['deleted_at', 'price', 'product_id']);
        }

        if (Schema::hasIndex('product_variants', ['name', 'slug', 'sku', 'color', 'size'], 'fulltext')) {
          $table->dropFullText(['name', 'slug', 'sku', 'color', 'size']);
        }
      });
    }

    $variant_per_product = 3;
    $workers             = 8;
    $total_products      = Product::count();
    $base                = intdiv($total_products, $workers);
    $remainder           = $total_products % $workers;
    $offset              = 0;
    $tasks               = [];

    for ($w = 0; $w < $workers; $w++) {
      $limit = $base + ($w < $remainder ? 1 : 0);
      if ($limit > 0) {
        $worker_offset  = $offset;
        $tasks[]        = static fn() => ProductVariantSeeder::seed_worker($worker_offset, $limit, $variant_per_product);
        $offset        += $limit;
      }
    }

    try {
      Concurrency::run($tasks, 3600);
    } finally {
      // Bangun ulang index harga & fulltext sekali jalan setelah seluruh varian masuk
      if ($is_mysql) {
        Schema::table('product_variants', function (Blueprint $table) {
          if (! Schema::hasIndex('product_variants', ['deleted_at', 'price', 'product_id'])) {
            $table->index(['deleted_at', 'price', 'product_id']);
          }

          if (! Schema::hasIndex('product_variants', ['name', 'slug', 'sku', 'color', 'size'], 'fulltext')) {
            $table->fullText(['name', 'slug', 'sku', 'color', 'size']);
          }
        });
      }
    }
  }
}
