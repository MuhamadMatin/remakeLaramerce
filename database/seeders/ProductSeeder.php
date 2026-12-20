<?php
namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Store;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
  /**
   * Jalankan 1 worker paralel untuk menyisipkan produk dengan distribusi tidak seragam.
   */
  public static function seed_worker(int $worker_id, int $jumlah): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $is_mysql     = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    $brand_ids    = DB::table('brands')->whereNull('deleted_at')->orderBy('id_brand')->pluck('id_brand')->all();
    $category_ids = DB::table('categories')->whereNull('deleted_at')->orderBy('id_category')->pluck('id_category')->all();
    $store_ids    = DB::table('stores')->whereNull('deleted_at')->orderBy('id_store')->pluck('id_store')->all();

    $brand_count    = count($brand_ids);
    $category_count = count($category_ids);
    $store_count    = count($store_ids);

    if ($brand_count === 0 || $category_count === 0 || $store_count === 0) {
      return;
    }

    // Batas segmen Pareto 3-tier untuk brand, kategori, dan toko
    $top_brand_cap    = max(1, (int) ceil($brand_count * 0.10));
    $mid_brand_cap    = max($top_brand_cap, (int) ceil($brand_count * 0.40));
    $top_category_cap = max(1, min($category_count, max(8, (int) ceil($category_count * 0.05))));
    $mid_category_cap = max($top_category_cap, (int) ceil($category_count * 0.30));
    $top_store_cap    = max(1, (int) ceil($store_count * 0.10));
    $mid_store_cap    = max($top_store_cap, (int) ceil($store_count * 0.40));

    $adjectives = [
      ['Pro', 'pro'], ['Ultra', 'ultra'], ['Smart', 'smart'], ['Prime', 'prime'],
      ['Elite', 'elite'], ['Air', 'air'], ['Max', 'max'], ['Neo', 'neo'],
      ['Classic', 'classic'], ['Urban', 'urban'], ['Active', 'active'], ['Core', 'core'],
      ['Studio', 'studio'], ['Flex', 'flex'], ['Aero', 'aero'], ['Apex', 'apex'],
      ['Nova', 'nova'], ['Pulse', 'pulse'], ['Vibe', 'vibe'], ['Zen', 'zen'],
      ['Luxe', 'luxe'], ['Swift', 'swift'], ['Edge', 'edge'], ['Pure', 'pure'],
      ['Fusion', 'fusion'], ['Dynamic', 'dynamic'], ['Essential', 'essential'], ['Signature', 'signature'],
      ['Compact', 'compact'], ['Turbo', 'turbo'],
    ];
    $adj_count     = count($adjectives);
    $top_adj_cap   = max(1, (int) ceil($adj_count * 0.25));
    $mid_adj_cap   = max($top_adj_cap, (int) ceil($adj_count * 0.60));

    $nouns = [
      ['Smartphone', 'smartphone'], ['Wireless Earbuds', 'wireless-earbuds'], ['Laptop', 'laptop'],
      ['GaN Charger', 'gan-charger'], ['Smartwatch', 'smartwatch'], ['Power Bank', 'power-bank'],
      ['Ultrabook', 'ultrabook'], ['Tablet', 'tablet'], ['ANC Headphones', 'anc-headphones'],
      ['USB-C Hub', 'usb-c-hub'], ['Gaming Phone', 'gaming-phone'], ['Gaming Laptop', 'gaming-laptop'],
      ['Wireless Charger', 'wireless-charger'], ['Laptop Stand', 'laptop-stand'], ['Pro Tablet', 'pro-tablet'],
      ['Creator Laptop', 'creator-laptop'], ['Cooling Pad', 'cooling-pad'], ['Laptop Sleeve', 'laptop-sleeve'],
      ['2-in-1 Laptop', '2-in-1-laptop'], ['Foldable Phone', 'foldable-phone'],
    ];
    $noun_count   = count($nouns);
    $top_noun_cap = max(1, (int) ceil($noun_count * 0.25));
    $mid_noun_cap = max($top_noun_cap, (int) ceil($noun_count * 0.60));

    $descriptions = [
      'Engineered with durable materials for everyday reliability, modern ergonomics, and long-lasting performance.',
      'Minimalist design built for comfort and versatility, carefully inspected to meet strict quality standards.',
      'Lightweight, responsive, and crafted with precision finishing suitable for work, travel, or leisure.',
      'High-efficiency construction combining contemporary styling with dependable daily functionality.',
      'Designed for smooth usability and clean aesthetics, backed by verified merchant quality assurance.',
    ];
    $desc_count = count($descriptions);

    $now_ts = time();
    $seq    = 0;

    if ($is_mysql) {
      DB::statement('SET UNIQUE_CHECKS = 0');
    }

    try {
      for ($i = 0; $i < $jumlah; $i += 20000) {
        $tx_limit = min($i + 20000, $jumlah);

        DB::transaction(function () use (
          $worker_id,
          $i,
          $tx_limit,
          &$seq,
          $brand_ids,
          $brand_count,
          $top_brand_cap,
          $mid_brand_cap,
          $category_ids,
          $category_count,
          $top_category_cap,
          $mid_category_cap,
          $store_ids,
          $store_count,
          $top_store_cap,
          $mid_store_cap,
          $adjectives,
          $adj_count,
          $top_adj_cap,
          $mid_adj_cap,
          $nouns,
          $noun_count,
          $top_noun_cap,
          $mid_noun_cap,
          $descriptions,
          $desc_count,
          $now_ts
        ) {
          for ($j = $i; $j < $tx_limit; $j += 2000) {
            $batch = min(2000, $tx_limit - $j);
            $rows  = [];

            for ($k = 0; $k < $batch; $k++) {
              $seq++;

              // Pareto 3-tier untuk brand (55% / 30% / 15%)
              $brand_roll = mt_rand(1, 100);
              if ($brand_roll <= 55) {
                $brand_id = $brand_ids[mt_rand(0, $top_brand_cap - 1)];
              } elseif ($brand_roll <= 85) {
                $brand_id = $brand_ids[mt_rand(0, $mid_brand_cap - 1)];
              } else {
                $brand_id = $brand_ids[mt_rand(0, $brand_count - 1)];
              }

              // Pareto 3-tier untuk kategori (50% / 35% / 15%)
              $category_roll = mt_rand(1, 100);
              if ($category_roll <= 50) {
                $category_id = $category_ids[mt_rand(0, $top_category_cap - 1)];
              } elseif ($category_roll <= 85) {
                $category_id = $category_ids[mt_rand(0, $mid_category_cap - 1)];
              } else {
                $category_id = $category_ids[mt_rand(0, $category_count - 1)];
              }

              // Pareto 3-tier untuk toko (55% / 30% / 15%)
              $store_roll = mt_rand(1, 100);
              if ($store_roll <= 55) {
                $store_id = $store_ids[mt_rand(0, $top_store_cap - 1)];
              } elseif ($store_roll <= 85) {
                $store_id = $store_ids[mt_rand(0, $mid_store_cap - 1)];
              } else {
                $store_id = $store_ids[mt_rand(0, $store_count - 1)];
              }

              // Bobot tidak seragam untuk kata sifat dan jenis produk
              $adj_roll = mt_rand(1, 100);
              if ($adj_roll <= 50) {
                $adj = $adjectives[mt_rand(0, $top_adj_cap - 1)];
              } elseif ($adj_roll <= 82) {
                $adj = $adjectives[mt_rand(0, $mid_adj_cap - 1)];
              } else {
                $adj = $adjectives[mt_rand(0, $adj_count - 1)];
              }

              $noun_roll = mt_rand(1, 100);
              if ($noun_roll <= 52) {
                $noun = $nouns[mt_rand(0, $top_noun_cap - 1)];
              } elseif ($noun_roll <= 85) {
                $noun = $nouns[mt_rand(0, $mid_noun_cap - 1)];
              } else {
                $noun = $nouns[mt_rand(0, $noun_count - 1)];
              }

              $is_active   = mt_rand(1, 100) <= 92 ? 1 : 0;
              $is_featured = ($is_active === 1 && mt_rand(1, 100) <= 20) ? 1 : 0;

              // Distribusi tanggal 365 hari dengan kurva lebih padat di 4 bulan terakhir
              $date_roll = mt_rand(1, 100);
              if ($date_roll <= 55) {
                $days_ago = mt_rand(0, 120);
              } elseif ($date_roll <= 85) {
                $days_ago = mt_rand(121, 240);
              } else {
                $days_ago = mt_rand(241, 365);
              }
              $timestamp = date('Y-m-d H:i:s', $now_ts - ($days_ago * 86400) - mt_rand(0, 86399));

              $rows[] = [
                'id_product'  => Str::orderedUuid()->toString(),
                'name'        => "{$adj[0]} {$noun[0]} {$worker_id}-{$seq}",
                'slug'        => "{$adj[1]}-{$noun[1]}-w{$worker_id}-{$seq}",
                'is_active'   => $is_active,
                'is_featured' => $is_featured,
                'description' => $descriptions[mt_rand(0, $desc_count - 1)],
                'brand_id'    => $brand_id,
                'category_id' => $category_id,
                'store_id'    => $store_id,
                'created_at'  => $timestamp,
                'updated_at'  => $timestamp,
                'created_by'  => 'seeder',
                'updated_by'  => 'seeder',
              ];
            }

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

    $is_mysql        = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    $product_indexes = [
      'products_deleted_at_created_at_index'                       => ['deleted_at', 'created_at'],
      'products_deleted_at_is_active_created_at_index'             => ['deleted_at', 'is_active', 'created_at'],
      'products_deleted_at_is_active_is_featured_created_at_index' => ['deleted_at', 'is_active', 'is_featured', 'created_at'],
      'products_category_brand_index'                              => ['category_id', 'brand_id', 'is_active', 'deleted_at', 'created_at'],
      'products_category_index'                                    => ['category_id', 'is_active', 'deleted_at', 'created_at'],
      'products_brand_index'                                       => ['brand_id', 'is_active', 'deleted_at', 'created_at'],
      'products_deleted_at_store_id_created_at_index'              => ['deleted_at', 'store_id', 'created_at'],
    ];

    // Nonaktifkan FK & index sekunder sementara agar insert 1 juta baris cepat
    if ($is_mysql) {
      $existing_fks = array_column(Schema::getForeignKeys('products'), 'name');

      Schema::table('products', function (Blueprint $table) use ($existing_fks, $product_indexes) {
        // Lepas FK brand & category karena MySQL memakai products_brand_index & products_category_index
        foreach (['products_brand_id_foreign', 'products_category_id_foreign'] as $fk_name) {
          if (in_array($fk_name, $existing_fks, true)) {
            $table->dropForeign($fk_name);
          }
        }

        foreach ($product_indexes as $index_name => $columns) {
          if (Schema::hasIndex('products', $index_name)) {
            $table->dropIndex($index_name);
          }
        }

        if (Schema::hasIndex('products', ['name', 'slug'], 'fulltext')) {
          $table->dropFullText(['name', 'slug']);
        }
      });
    }

    $workers   = 8;
    $total     = 1000000;
    $base      = intdiv($total, $workers);
    $remainder = $total % $workers;
    $tasks     = [];

    for ($w = 0; $w < $workers; $w++) {
      $jumlah    = $base + ($w < $remainder ? 1 : 0);
      $worker_id = $w + 1;
      if ($jumlah > 0) {
        $tasks[] = static fn() => ProductSeeder::seed_worker($worker_id, $jumlah);
      }
    }

    try {
      Concurrency::run($tasks, 3600);
    } finally {
      // Bangun ulang seluruh index sekali jalan setelah seluruh baris masuk
      if ($is_mysql) {
        Schema::table('products', function (Blueprint $table) use ($product_indexes) {
          foreach ($product_indexes as $index_name => $columns) {
            if (! Schema::hasIndex('products', $index_name)) {
              $table->index($columns, $index_name);
            }
          }

          if (! Schema::hasIndex('products', ['name', 'slug'], 'fulltext')) {
            $table->fullText(['name', 'slug']);
          }
        });

        // Pasang kembali FK setelah index terbentuk agar MySQL memakai index composite yang ada
        $existing_fks = array_column(Schema::getForeignKeys('products'), 'name');

        Schema::table('products', function (Blueprint $table) use ($existing_fks) {
          if (! in_array('products_brand_id_foreign', $existing_fks, true)) {
            $table->foreign('brand_id')->references('id_brand')->on('brands')->nullOnDelete();
          }

          if (! in_array('products_category_id_foreign', $existing_fks, true)) {
            $table->foreign('category_id')->references('id_category')->on('categories')->cascadeOnDelete();
          }
        });
      }
    }
  }
}
