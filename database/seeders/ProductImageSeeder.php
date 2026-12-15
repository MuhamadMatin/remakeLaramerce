<?php
namespace Database\Seeders;

use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductImageSeeder extends Seeder
{
  /**
   * Jalankan 1 worker paralel untuk menyisipkan 2-3 gambar per varian pada irisan offset.
   */
  public static function seed_worker(int $offset, int $limit): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $is_mysql    = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    $chunk       = 2000;
    $factory     = ProductImage::factory();
    $variant_ids = ProductVariant::orderBy('id_product_variant')
      ->skip($offset)->take($limit)
      ->pluck('id_product_variant')->all();

    if ($is_mysql) {
      DB::statement('SET UNIQUE_CHECKS = 0');
    }

    try {
      foreach (array_chunk($variant_ids, 6000) as $tx_group) {
        DB::transaction(function () use ($factory, $chunk, $tx_group) {
          $rows = [];

          foreach ($tx_group as $idx => $variant_id) {
            $jumlah_gambar = 2 + ($idx % 2);

            for ($slot = 1; $slot <= $jumlah_gambar; $slot++) {
              $rows[] = $factory->raw([
                'product_variant_id' => $variant_id,
                'is_primary'         => $slot === 1 ? 1 : 0,
              ]);

              if (count($rows) >= $chunk) {
                DB::table('product_images')->insert($rows);
                $rows = [];
              }
            }
          }

          if (! empty($rows)) {
            DB::table('product_images')->insert($rows);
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
    if (! ProductVariant::exists()) {
      $this->call(ProductVariantSeeder::class);
    }

    $workers        = 8;
    $total_variants = ProductVariant::count();
    $base           = intdiv($total_variants, $workers);
    $remainder      = $total_variants % $workers;
    $offset         = 0;
    $tasks          = [];

    for ($w = 0; $w < $workers; $w++) {
      $limit = $base + ($w < $remainder ? 1 : 0);
      if ($limit > 0) {
        $worker_offset  = $offset;
        $tasks[]        = static fn () => ProductImageSeeder::seed_worker($worker_offset, $limit);
        $offset        += $limit;
      }
    }

    Concurrency::run($tasks, 3600);
  }
}
