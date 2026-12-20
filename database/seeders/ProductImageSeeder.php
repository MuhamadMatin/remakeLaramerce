<?php
namespace Database\Seeders;

use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductImageSeeder extends Seeder
{
  /**
   * Jalankan 1 worker paralel untuk menyisipkan 1-2 gambar per varian pada partisi rentang PK.
   */
  public static function seed_worker(string $min_id, ?string $max_id): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $is_mysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);

    $sample_images = [
      'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=800&q=80',
      'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=800&q=80',
      'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=800&q=80',
      'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=800&q=80',
      'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=800&q=80',
      'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&q=80',
      'https://images.unsplash.com/photo-1583394838336-acd977736f90?w=800&q=80',
      'https://images.unsplash.com/photo-1615663245857-ac93bb7c39e7?w=800&q=80',
      'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=800&q=80',
    ];
    $image_count   = count($sample_images);
    $top_image_cap = 3;
    $mid_image_cap = 6;
    $now_ts        = time();
    $cursor        = $min_id;
    $is_first      = true;

    if ($is_mysql) {
      DB::statement('SET UNIQUE_CHECKS = 0');
    }

    try {
      while (true) {
        $query = DB::table('product_variants')->orderBy('id_product_variant');

        if ($is_first) {
          $query->where('id_product_variant', '>=', $cursor);
          $is_first = false;
        } else {
          $query->where('id_product_variant', '>', $cursor);
        }

        if ($max_id !== null) {
          $query->where('id_product_variant', '<', $max_id);
        }

        $variant_ids = $query->limit(5000)->pluck('id_product_variant')->all();
        if (empty($variant_ids)) {
          break;
        }

        $cursor = end($variant_ids);

        DB::transaction(function () use (
          $variant_ids,
          $sample_images,
          $image_count,
          $top_image_cap,
          $mid_image_cap,
          $now_ts
        ) {
          $rows = [];

          foreach ($variant_ids as $variant_id) {
            // Distribusi tidak seragam: ~35% punya 1 gambar, ~65% punya 2 gambar
            $jumlah_gambar = mt_rand(1, 100) <= 35 ? 1 : 2;

            $img_roll    = mt_rand(1, 100);
            $primary_idx = $img_roll <= 52
              ? mt_rand(0, $top_image_cap - 1)
              : ($img_roll <= 84 ? mt_rand(0, $mid_image_cap - 1) : mt_rand(0, $image_count - 1));

            $date_roll = mt_rand(1, 100);
            $days_ago  = $date_roll <= 55
              ? mt_rand(0, 120)
              : ($date_roll <= 85 ? mt_rand(121, 240) : mt_rand(241, 365));
            $timestamp = date('Y-m-d H:i:s', $now_ts - ($days_ago * 86400) - mt_rand(0, 86399));

            for ($slot = 1; $slot <= $jumlah_gambar; $slot++) {
              if ($slot === 1) {
                $chosen_idx = $primary_idx;
              } else {
                $sec_roll   = mt_rand(1, 100);
                $chosen_idx = $sec_roll <= 52
                  ? mt_rand(0, $top_image_cap - 1)
                  : ($sec_roll <= 84 ? mt_rand(0, $mid_image_cap - 1) : mt_rand(0, $image_count - 1));

                if ($chosen_idx === $primary_idx) {
                  $chosen_idx = ($primary_idx + mt_rand(1, $image_count - 1)) % $image_count;
                }
              }

              $rows[] = [
                'id_product_image'   => Str::orderedUuid()->toString(),
                'image_path'         => $sample_images[$chosen_idx],
                'is_primary'         => $slot === 1 ? 1 : 0,
                'product_variant_id' => $variant_id,
                'created_at'         => $timestamp,
                'updated_at'         => $timestamp,
                'created_by'         => 'seeder',
                'updated_by'         => 'seeder',
              ];

              if (count($rows) >= 2000) {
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

    $total_variants = DB::table('product_variants')->count();
    if ($total_variants === 0) {
      return;
    }

    $workers     = 8;
    $base        = intdiv($total_variants, $workers);
    $remainder   = $total_variants % $workers;
    $offset      = 0;
    $current_min = DB::table('product_variants')->orderBy('id_product_variant')->value('id_product_variant');
    $tasks       = [];

    for ($w = 0; $w < $workers; $w++) {
      $limit = $base + ($w < $remainder ? 1 : 0);
      if ($limit <= 0 || $current_min === null) {
        continue;
      }

      $min_id = $current_min;
      $max_id = null;
      if ($w < $workers - 1 && ($offset + $limit) < $total_variants) {
        $max_id = DB::table('product_variants')
          ->orderBy('id_product_variant')
          ->skip($offset + $limit)
          ->take(1)
          ->value('id_product_variant');
      }

      $tasks[]     = static fn () => ProductImageSeeder::seed_worker($min_id, $max_id);
      $current_min = $max_id;
      $offset     += $limit;
    }

    Concurrency::run($tasks, 3600);
  }
}
