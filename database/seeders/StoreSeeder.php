<?php
namespace Database\Seeders;

use App\Models\Owner;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StoreSeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    if (! Owner::exists()) {
      $this->call(OwnerSeeder::class);
    }

    DB::disableQueryLog();

    $chunk   = 1000;
    $factory = Store::factory();

    DB::transaction(function () use ($chunk, $factory) {
      DB::table('owners')->whereNull('store_id')->whereNull('deleted_at')
        ->select('id_owner')->chunkById($chunk, function ($owners) use ($factory) {
        $rows = [];

        foreach ($owners as $owner) {
          $rows[] = $factory->raw([
            'owner_id' => $owner->id_owner,
          ]);
        }

        DB::table('stores')->insert($rows);

        // restore relation owner to store
        foreach ($rows as $row) {
          DB::table('owners')->where('id_owner', $row['owner_id'])
            ->update(['store_id' => $row['id_store']]);
        }
      }, 'id_owner');
    });
  }
}
