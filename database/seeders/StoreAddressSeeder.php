<?php
namespace Database\Seeders;

use App\Models\Store;
use App\Models\StoreAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreAddressSeeder extends Seeder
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
    Schema::disableForeignKeyConstraints();

    $total       = 16668;
    $chunk       = 1000;
    $store_ids   = Store::pluck('id_store')->all();
    $store_count = count($store_ids);

    try {
      DB::transaction(function () use ($chunk, $store_ids, $store_count, $total) {
        $rows = [];

        for ($i = 0; $i < $total; $i++) {
          $is_primary = $i < $store_count;

          $rows[] = StoreAddress::factory()->raw([
            'store_id'   => $store_ids[$i % $store_count],
            'is_primary' => $is_primary ? 1 : 0,
            'label'      => $is_primary ? 'store' : 'warehouse',
          ]);

          if (count($rows) >= $chunk) {
            DB::table('store_addresses')->insert($rows);
            $rows = [];
          }
        }

        if (! empty($rows)) {
          DB::table('store_addresses')->insert($rows);
        }
      });
    } finally {
      Schema::enableForeignKeyConstraints();
    }
  }
}
