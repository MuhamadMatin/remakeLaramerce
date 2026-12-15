<?php
namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Owner;
use App\Models\Product;
use App\Models\Store;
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

    $chunk       = 2000;
    $brand_id    = Brand::pluck('id_brand')->all();
    $category_id = Category::pluck('id_category')->all();
    $store_id    = Store::pluck('id_store')->all();

    try {
      for ($i = 0; $i < $jumlah; $i += 20000) {
        $tx_limit = min($i + 20000, $jumlah);

        DB::transaction(function () use ($chunk, $i, $tx_limit, $brand_id, $category_id, $store_id) {
          for ($j = $i; $j < $tx_limit; $j += $chunk) {
            $batch = min($chunk, $tx_limit - $j);
            $rows  = Product::factory($batch)->raw(fn() => [
              'brand_id'    => $brand_id[array_rand($brand_id)],
              'category_id' => $category_id[array_rand($category_id)],
              'store_id'    => $store_id[array_rand($store_id)],
            ]);

            DB::table('products')->insert($rows);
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

    Concurrency::run($tasks, 3600);
  }
}
