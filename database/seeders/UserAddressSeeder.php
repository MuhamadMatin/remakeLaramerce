<?php
namespace Database\Seeders;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserAddressSeeder extends Seeder
{

  /**
   * Jalankan 1 worker paralel untuk membuat alamat bagi sebagian user.
   */
  public static function seed_worker(int $offset, int $limit): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $chunk    = 1000;
    $user_ids = User::orderBy('id_user')
      ->skip($offset)
      ->take($limit)
      ->pluck('id_user')
      ->all();

    try {
      foreach (array_chunk($user_ids, 10000) as $tx_group) {
        DB::transaction(function () use ($tx_group, $chunk) {
          foreach (array_chunk($tx_group, $chunk) as $chunk_id) {
            $rows = [];
            foreach ($chunk_id as $user_id) {
              $rows[] = UserAddress::factory()->raw([
                'user_id'    => $user_id,
                'is_primary' => 1,
              ]);
            }

            DB::table('user_addresses')->insert($rows);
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
    if (! User::exists()) {
      $this->call(UserSeeder::class);
    }

    $workers     = 4;
    $total_users = User::count();
    $base        = intdiv($total_users, $workers);
    $remainder   = $total_users % $workers;
    $offset      = 0;
    $tasks       = [];

    for ($w = 0; $w < $workers; $w++) {
      $limit = $base + ($w < $remainder ? 1 : 0);
      if ($limit > 0) {
        $worker_offset  = $offset;
        $tasks[]        = static fn() => UserAddressSeeder::seed_worker($worker_offset, $limit);
        $offset        += $limit;
      }
    }

    Concurrency::run($tasks, 3600);
  }
}
