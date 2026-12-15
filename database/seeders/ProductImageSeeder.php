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
   * Jalankan 1 worker paralel untuk menyisipkan 3-5 gambar per varian sampai target tercapai.
   */
  public static function seed_worker(int $offset, int $limit, int $target_images): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $chunk       = 2000;
    $variant_ids = ProductVariant::orderBy('id_product_variant')
      ->skip($offset)->take($limit)
      ->pluck('id_product_variant')->all();

    $inserted = 0;

    try {
      foreach (array_chunk($variant_ids, 6000) as $tx_group) {
        if ($inserted >= $target_images) {
          break;
        }

        DB::transaction(function () use ($chunk, $tx_group, $target_images, &$inserted) {
          $rows = [];

          foreach ($tx_group as $idx => $variant_id) {
            if ($inserted >= $target_images) {
              break;
            }

            $jumlah_gambar = min(3 + ($idx % 3), $target_images - $inserted);

            for ($slot = 1; $slot <= $jumlah_gambar; $slot++) {
              $rows[] = ProductImage::factory()->raw([
                'product_variant_id' => $variant_id,
                'is_primary'         => $slot === 1 ? 1 : 0,
              ]);
              $inserted++;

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
    $total          = 2000000;
    $total_variants = ProductVariant::count();
    $base_images    = intdiv($total, $workers);
    $rem_images     = $total % $workers;
    $offset         = 0;
    $tasks          = [];

    for ($w = 0; $w < $workers; $w++) {
      $worker_images   = $base_images + ($w < $rem_images ? 1 : 0);
      $needed_variants = (int) ceil($worker_images / 4) + 6;
      $worker_variants = max(0, min($needed_variants, $total_variants - $offset));

      if ($worker_images > 0 && $worker_variants > 0) {
        $worker_offset  = $offset;
        $tasks[]        = static fn() => ProductImageSeeder::seed_worker($worker_offset, $worker_variants, $worker_images);
        $offset        += $worker_variants;
      }
    }

    Concurrency::run($tasks, 3600);
  }
}
