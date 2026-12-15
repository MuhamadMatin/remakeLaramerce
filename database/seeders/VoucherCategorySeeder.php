<?php
namespace Database\Seeders;

use App\Models\Category;
use App\Models\Voucher;
use App\Models\VoucherCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VoucherCategorySeeder extends Seeder
{
  public const MIN_TOTAL = 6500;
  public const CHUNK     = 1000;

  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $started_at = microtime(true);

    if (! Voucher::exists()) {
      $this->call(VoucherSeeder::class);
    }

    if (! Category::exists()) {
      $this->call(CategorySeeder::class);
    }

    DB::disableQueryLog();

    $existing_count = VoucherCategory::withTrashed()->count();
    if ($existing_count >= self::MIN_TOTAL) {
      $elapsed = round(microtime(true) - $started_at, 2);
      if ($this->command) {
        $this->command->info(sprintf('VoucherCategorySeeder: already has %d rows in %.2fs.', $existing_count, $elapsed));
      }
      return;
    }

    $voucher_ids    = DB::table('vouchers')->whereNull('deleted_at')->pluck('id_voucher')->all();
    $category_ids   = DB::table('categories')->whereNull('deleted_at')->orderBy('created_at')->pluck('id_category')->all();
    $category_count = count($category_ids);

    if (empty($voucher_ids) || $category_count === 0) {
      return;
    }

    $existing_pairs  = [];
    $mapped_vouchers = [];
    foreach (DB::table('voucher_categories')->select('voucher_id', 'category_id')->get() as $row) {
      $existing_pairs["{$row->voucher_id}:{$row->category_id}"] = true;
      $mapped_vouchers[$row->voucher_id]                       = true;
    }

    $now       = date('Y-m-d H:i:s');
    $rows      = [];
    $slot_pool = [1, 2, 2, 3, 3, 3, 4, 4, 5];
    $core_cap  = min(8, $category_count);
    $mid_cap   = min(200, $category_count);

    foreach ($voucher_ids as $voucher_id) {
      if (isset($mapped_vouchers[$voucher_id])) {
        continue;
      }

      // ~20% voucher berlaku untuk semua kategori (tanpa pembatasan kategori)
      if (mt_rand(1, 100) <= 20) {
        continue;
      }

      $slots = min($category_count, $slot_pool[mt_rand(0, count($slot_pool) - 1)]);
      for ($c = 0; $c < $slots; $c++) {
        $roll = mt_rand(1, 100);
        if ($roll <= 55) {
          $category_id = $category_ids[mt_rand(0, $core_cap - 1)];
        } elseif ($roll <= 85) {
          $category_id = $category_ids[mt_rand(0, $mid_cap - 1)];
        } else {
          $category_id = $category_ids[mt_rand(0, $category_count - 1)];
        }

        $pair_key = "{$voucher_id}:{$category_id}";
        if (isset($existing_pairs[$pair_key])) {
          continue;
        }
        $existing_pairs[$pair_key] = true;

        $rows[] = [
          'id_voucher_category' => Str::orderedUuid()->toString(),
          'voucher_id'          => $voucher_id,
          'category_id'         => $category_id,
          'created_at'          => $now,
          'updated_at'          => $now,
          'created_by'          => 'seeder',
          'updated_by'          => 'seeder',
        ];
      }
    }

    // Pastikan total mencapai MIN_TOTAL (aman di atas batas minimum 5.000)
    $voucher_total = count($voucher_ids);
    $guard         = 0;
    while (($existing_count + count($rows)) < self::MIN_TOTAL && $guard < 50000) {
      $guard++;
      $voucher_id  = $voucher_ids[$guard % $voucher_total];
      $category_id = $category_ids[mt_rand(0, $category_count - 1)];
      $pair_key    = "{$voucher_id}:{$category_id}";

      if (isset($existing_pairs[$pair_key])) {
        continue;
      }
      $existing_pairs[$pair_key] = true;

      $rows[] = [
        'id_voucher_category' => Str::orderedUuid()->toString(),
        'voucher_id'          => $voucher_id,
        'category_id'         => $category_id,
        'created_at'          => $now,
        'updated_at'          => $now,
        'created_by'          => 'seeder',
        'updated_by'          => 'seeder',
      ];
    }

    if (! empty($rows)) {
      DB::transaction(function () use ($rows) {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
          DB::table('voucher_categories')->insert($chunk);
        }
      });
    }

    $elapsed = round(microtime(true) - $started_at, 2);
    if ($this->command) {
      $this->command->info(sprintf('VoucherCategorySeeder: inserted %d rows (total: %d) in %.2fs.', count($rows), VoucherCategory::count(), $elapsed));
    }
  }
}
