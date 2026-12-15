<?php
namespace Database\Seeders;

use App\Models\ProductDiscount;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductDiscountSeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    if (! Store::exists()) {
      $this->call(StoreSeeder::class);
    }

    DB::disableQueryLog();

    $total       = 500;
    $store_ids   = Store::pluck('id_store')->all();
    $store_count = count($store_ids);
    $rows        = [];

    for ($i = 1; $i <= $total; $i++) {
      $is_platform = ($i % 5 === 0);

      $rows[] = ProductDiscount::factory()->raw([
        'store_id' => $is_platform ? null : $store_ids[($i - 1) % $store_count],
      ]);
    }

    DB::table('product_discounts')->insert($rows);
  }
}
