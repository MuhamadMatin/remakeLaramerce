<?php
namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Owner;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductSeeder extends Seeder
{
  /**
   * Jalankan 1 worker paralel untuk menyisipkan produk secara batch.
   */
  public static function seed_worker(int $jumlah): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $is_mysql    = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    $chunk       = 2000;
    $factory     = Product::factory();
    $brand_id    = Brand::pluck('id_brand')->all();
    $category_id = Category::pluck('id_category')->all();
    $store_id    = Store::pluck('id_store')->all();

    if ($is_mysql) {
      DB::statement('SET UNIQUE_CHECKS = 0');
    }

    try {
      for ($i = 0; $i < $jumlah; $i += 20000) {
        $tx_limit = min($i + 20000, $jumlah);

        DB::transaction(function () use ($factory, $chunk, $i, $tx_limit, $brand_id, $category_id, $store_id) {
          for ($j = $i; $j < $tx_limit; $j += $chunk) {
            $batch = min($chunk, $tx_limit - $j);
            $rows  = $factory->count($batch)->raw(fn() => [
              'brand_id'    => $brand_id[array_rand($brand_id)],
              'category_id' => $category_id[array_rand($category_id)],
              'store_id'    => $store_id[array_rand($store_id)],
            ]);

            DB::table('products')->insert($rows);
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
    if (! Category::exists()) {
      $this->call(CategorySeeder::class);
    }

    if (! Brand::exists()) {
      $this->call(BrandSeeder::class);
    }

    if (! Store::exists()) {
      $this->call(StoreSeeder::class);
    }

    if (! Owner::exists()) {
      $this->call(OwnerSeeder::class);
    }

    $is_mysql        = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    $product_indexes = [
      ['deleted_at', 'created_at'],
      ['deleted_at', 'is_active', 'created_at'],
      ['deleted_at', 'is_active', 'is_featured', 'created_at'],
      ['deleted_at', 'is_active', 'category_id', 'created_at'],
      ['deleted_at', 'is_active', 'brand_id', 'created_at'],
      ['deleted_at', 'store_id', 'created_at'],
    ];

    // nonactive fullindex because is slowdown seeder
    if ($is_mysql) {
      Schema::table('products', function (Blueprint $table) use ($product_indexes) {
        foreach ($product_indexes as $columns) {
          if (Schema::hasIndex('products', $columns)) {
            $table->dropIndex($columns);
          }
        }

        if (Schema::hasIndex('products', ['name', 'slug'], 'fulltext')) {
          $table->dropFullText(['name', 'slug']);
        }
      });
    }

    $workers   = 8;
    $total     = 500000;
    $base      = intdiv($total, $workers);
    $remainder = $total % $workers;
    $tasks     = [];

    for ($w = 0; $w < $workers; $w++) {
      $jumlah = $base + ($w < $remainder ? 1 : 0);
      if ($jumlah > 0) {
        $tasks[] = static fn() => ProductSeeder::seed_worker($jumlah);
      }
    }

    try {
      Concurrency::run($tasks, 3600);
    } finally {
      // Bangun ulang seluruh index sekali jalan setelah seluruh baris masuk
      if ($is_mysql) {
        Schema::table('products', function (Blueprint $table) use ($product_indexes) {
          foreach ($product_indexes as $columns) {
            if (! Schema::hasIndex('products', $columns)) {
              $table->index($columns);
            }
          }

          if (! Schema::hasIndex('products', ['name', 'slug'], 'fulltext')) {
            $table->fullText(['name', 'slug']);
          }
        });
      }
    }
  }
}
