<?php
namespace Database\Seeders;

use App\Models\Category;
use App\Models\Voucher;
use App\Models\VoucherCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VoucherCategorySeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    if (! Voucher::exists()) {
      $this->call(VoucherSeeder::class);
    }

    if (! Category::exists()) {
      $this->call(CategorySeeder::class);
    }

    DB::disableQueryLog();

    $total          = 1000;
    $voucher_ids    = Voucher::pluck('id_voucher')->all();
    $category_ids   = Category::pluck('id_category')->all();
    $category_count = count($category_ids);
    $rows           = [];

    foreach ($voucher_ids as $index => $voucher_id) {
      if (($index + 1) % 2 !== 0 || $category_count === 0) {
        continue;
      }

      $slot_count = min($category_count, (($index + 1) % 3) + 1);
      $used_cats  = [];

      for ($c = 0; $c < $slot_count; $c++) {
        $category_id = $category_ids[($index + ($c * 3)) % $category_count];
        if (isset($used_cats[$category_id])) {
          continue;
        }
        $used_cats[$category_id] = true;

        $rows[] = VoucherCategory::factory()->raw([
          'voucher_id'  => $voucher_id,
          'category_id' => $category_id,
        ]);

        if (count($rows) >= $total) {
          DB::table('voucher_categories')->insert($rows);
          $rows = [];
        }
      }
    }

    if (! empty($rows)) {
      DB::table('voucher_categories')->insert($rows);
    }
  }
}
