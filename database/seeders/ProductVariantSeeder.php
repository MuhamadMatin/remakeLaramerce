<?php
namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductVariantSeeder extends Seeder
{
  /**
   * Jalankan 1 worker paralel untuk membuat 1-3 varian per produk pada partisi rentang PK.
   */
  public static function seed_worker(
    int $worker_id,
    string $min_id,
    ?string $max_id,
    int $expected_products,
    int $target_variants
  ): void {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $is_mysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);

    $colors = [
      ['Midnight Black', 'midnight-black'],
      ['Graphite Silver', 'graphite-silver'],
      ['Pearl White', 'pearl-white'],
      ['Space Gray', 'space-gray'],
      ['Ocean Blue', 'ocean-blue'],
      ['Forest Green', 'forest-green'],
      ['Rose Gold', 'rose-gold'],
      ['Sunset Orange', 'sunset-orange'],
    ];
    $color_count   = count($colors);
    $top_color_cap = 3;
    $mid_color_cap = 6;

    $sizes = [
      ['8GB / 256GB', '8gb-256gb'],
      ['12GB / 256GB', '12gb-256gb'],
      ['16GB / 512GB', '16gb-512gb'],
      ['8GB / 128GB', '8gb-128gb'],
      ['12GB / 512GB', '12gb-512gb'],
      ['16GB / 1TB', '16gb-1tb'],
      ['32GB / 1TB', '32gb-1tb'],
      ['32GB / 2TB', '32gb-2tb'],
    ];
    $size_count   = count($sizes);
    $top_size_cap = 3;
    $mid_size_cap = 6;

    $now_ts       = time();
    $cursor       = $min_id;
    $is_first     = true;
    $processed    = 0;
    $rem_variants = $target_variants;
    $local_seq    = 0;

    if ($is_mysql) {
      DB::statement('SET UNIQUE_CHECKS = 0');
    }

    try {
      while ($rem_variants > 0) {
        $query = DB::table('products')->orderBy('id_product');

        if ($is_first) {
          $query->where('id_product', '>=', $cursor);
          $is_first = false;
        } else {
          $query->where('id_product', '>', $cursor);
        }

        if ($max_id !== null) {
          $query->where('id_product', '<', $max_id);
        }

        $product_ids = $query->limit(5000)->pluck('id_product')->all();
        if (empty($product_ids)) {
          break;
        }

        $cursor = end($product_ids);

        DB::transaction(function () use (
          $worker_id,
          $product_ids,
          $expected_products,
          &$processed,
          &$rem_variants,
          &$local_seq,
          $colors,
          $color_count,
          $top_color_cap,
          $mid_color_cap,
          $sizes,
          $size_count,
          $top_size_cap,
          $mid_size_cap,
          $now_ts
        ) {
          $rows = [];

          foreach ($product_ids as $product_id) {
            if ($rem_variants <= 0) {
              break;
            }

            $rem_products_after = max(0, $expected_products - $processed - 1);
            $min_slots          = max(1, $rem_variants - ($rem_products_after * 3));
            $max_slots          = min(3, $rem_variants - $rem_products_after);

            // Bobot dasar tidak seragam: 84% 1 varian, 12% 2 varian, 4% 3 varian (rata-rata 1,2)
            $slot_roll     = mt_rand(1, 100);
            $desired_slots = $slot_roll <= 84 ? 1 : ($slot_roll <= 96 ? 2 : 3);
            $slots         = max($min_slots, min($max_slots, $desired_slots));

            $processed++;
            $rem_variants -= $slots;
            $used_combos   = [];

            for ($slot = 1; $slot <= $slots; $slot++) {
              $local_seq++;

              // Pilih kombinasi warna dan ukuran unik per produk dengan bobot popularitas
              $color_idx = 0;
              $size_idx  = 0;
              for ($attempt = 0; $attempt < 10; $attempt++) {
                $c_roll    = mt_rand(1, 100);
                $color_idx = $c_roll <= 58
                  ? mt_rand(0, $top_color_cap - 1)
                  : ($c_roll <= 88 ? mt_rand(0, $mid_color_cap - 1) : mt_rand(0, $color_count - 1));

                $s_roll   = mt_rand(1, 100);
                $size_idx = $s_roll <= 55
                  ? mt_rand(0, $top_size_cap - 1)
                  : ($s_roll <= 85 ? mt_rand(0, $mid_size_cap - 1) : mt_rand(0, $size_count - 1));

                $combo_key = "{$color_idx}:{$size_idx}";
                if (! isset($used_combos[$combo_key])) {
                  $used_combos[$combo_key] = true;
                  break;
                }
              }

              $color = $colors[$color_idx];
              $size  = $sizes[$size_idx];

              // Distribusi harga 3-tier: 35% budget, 45% menengah, 20% flagship
              $price_roll = mt_rand(1, 100);
              if ($price_roll <= 35) {
                $price = mt_rand(10, 60) * 5000;
              } elseif ($price_roll <= 80) {
                $price = mt_rand(70, 300) * 5000;
              } else {
                $price = mt_rand(320, 1000) * 5000;
              }

              // Distribusi stok 4-tier: 5% habis, 20% rendah, 55% normal, 20% tinggi
              $stock_roll = mt_rand(1, 100);
              if ($stock_roll <= 5) {
                $stock = 0;
              } elseif ($stock_roll <= 25) {
                $stock = mt_rand(1, 10);
              } elseif ($stock_roll <= 80) {
                $stock = mt_rand(11, 60);
              } else {
                $stock = mt_rand(61, 250);
              }

              // Distribusi berat 3-tier: aksesori, gadget, dan perangkat besar
              $weight_roll = mt_rand(1, 100);
              if ($weight_roll <= 45) {
                $weight = mt_rand(100, 400);
              } elseif ($weight_roll <= 80) {
                $weight = mt_rand(401, 900);
              } else {
                $weight = mt_rand(1200, 2800);
              }

              $is_active = $slot === 1
                ? (mt_rand(1, 100) <= 96 ? 1 : 0)
                : (mt_rand(1, 100) <= 90 ? 1 : 0);

              $date_roll = mt_rand(1, 100);
              $days_ago  = $date_roll <= 55
                ? mt_rand(0, 120)
                : ($date_roll <= 85 ? mt_rand(121, 240) : mt_rand(241, 365));
              $timestamp = date('Y-m-d H:i:s', $now_ts - ($days_ago * 86400) - mt_rand(0, 86399));

              $rows[] = [
                'id_product_variant' => Str::orderedUuid()->toString(),
                'name'               => "{$color[0]} / {$size[0]}",
                'slug'               => "var-{$color[1]}-{$size[1]}-w{$worker_id}-{$local_seq}",
                'description'        => "Specification: Color {$color[0]}, Size {$size[0]}. Durable daily grade.",
                'is_variant_active'  => $is_active,
                'sku'                => "SKU-W{$worker_id}-" . str_pad((string) $local_seq, 7, '0', STR_PAD_LEFT),
                'weight'             => $weight,
                'stock'              => $stock,
                'price'              => $price,
                'color'              => $color[0],
                'size'               => $size[0],
                'product_id'         => $product_id,
                'created_at'         => $timestamp,
                'updated_at'         => $timestamp,
                'created_by'         => 'seeder',
                'updated_by'         => 'seeder',
              ];

              if (count($rows) >= 2000) {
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

    $total_products = DB::table('products')->count();
    if ($total_products === 0) {
      return;
    }

    $is_mysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);

    // Nonaktifkan index sekunder & fulltext sementara agar insert 1,2 juta varian cepat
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

    $workers          = 8;
    $target_total     = min(max($total_products, 1200000), $total_products * 3);
    $base             = intdiv($total_products, $workers);
    $remainder        = $total_products % $workers;
    $offset           = 0;
    $remaining_target = $target_total;
    $current_min      = DB::table('products')->orderBy('id_product')->value('id_product');
    $tasks            = [];

    for ($w = 0; $w < $workers; $w++) {
      $limit = $base + ($w < $remainder ? 1 : 0);
      if ($limit <= 0 || $current_min === null) {
        continue;
      }

      $min_id = $current_min;
      $max_id = null;
      if ($w < $workers - 1 && ($offset + $limit) < $total_products) {
        $max_id = DB::table('products')
          ->orderBy('id_product')
          ->skip($offset + $limit)
          ->take(1)
          ->value('id_product');
      }

      $rem_prod_other  = $total_products - $offset - $limit;
      $min_w           = max($limit, $remaining_target - ($rem_prod_other * 3));
      $max_w           = min($limit * 3, $remaining_target - $rem_prod_other);
      $ideal_w         = (int) round($remaining_target * ($limit / max(1, $total_products - $offset)));
      $worker_variants = max($min_w, min($max_w, $ideal_w));

      $worker_id         = $w + 1;
      $tasks[]           = static fn() => ProductVariantSeeder::seed_worker(
        $worker_id,
        $min_id,
        $max_id,
        $limit,
        $worker_variants
      );
      $remaining_target -= $worker_variants;
      $current_min       = $max_id;
      $offset           += $limit;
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
