<?php
namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreSeeder extends Seeder
{

  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    if (! User::exists()) {
      $this->call(UserSeeder::class);
    }

    $total = 16666;
    $chunk = 1000;
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    try {
      DB::transaction(function () use ($chunk, $total) {
        for ($i = 0; $i < $total; $i += $chunk) {
          $batch = min($chunk, $total - $i);
          $rows  = Store::factory($batch)->raw();
          DB::table('stores')->insert($rows);
        }
      });
    } finally {
      Schema::enableForeignKeyConstraints();
    }
  }
}
