<?php
namespace Database\Seeders;

use App\Models\Owner;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OwnerSeeder extends Seeder
{

  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    if (! User::exists()) {
      $this->call(UserSeeder::class);
    }

    if (! Store::exists()) {
      $this->call(StoreSeeder::class);
    }

    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $chunk         = 1000;
    $owner_user_id = User::where('username', 'owner')->value('id_user');
    $user_ids      = User::whereNotIn('username', ['admin', 'user', 'google_user', 'owner', 'staff', 'customer'])
      ->pluck('id_user')
      ->all();
    $user_count = count($user_ids);
    $user_index = 0;
    $is_first   = true;

    try {
      DB::transaction(function () use ($chunk, $owner_user_id, $user_ids, $user_count, &$user_index, &$is_first) {
        Store::select('id_store', 'owner_id')->chunkById($chunk, function ($stores) use ($owner_user_id, $user_ids, $user_count, &$user_index, &$is_first) {
          $rows = [];

          foreach ($stores as $store) {
            if ($is_first && $owner_user_id) {
              $user_id  = $owner_user_id;
              $is_first = false;
            } elseif ($user_count > 0) {
              $user_id = $user_ids[$user_index % $user_count];
              $user_index++;
            } else {
              $user_id = $owner_user_id;
            }

            $rows[] = Owner::factory()->raw([
              'id_owner' => $store->owner_id,
              'user_id'  => $user_id,
              'store_id' => $store->id_store,
            ]);
          }

          DB::table('owners')->insert($rows);
        }, 'id_store');
      });
    } finally {
      Schema::enableForeignKeyConstraints();
    }

    // Sinkronkan role owner pada user yang menjadi pemilik toko
    $owner_role_id    = Role::where('slug', 'owner')->value('id_role');
    $customer_role_id = Role::where('slug', 'customer')->value('id_role');

    if ($owner_role_id && $customer_role_id) {
      DB::table('users')
        ->whereIn('id_user', DB::table('owners')->select('user_id'))
        ->where('role_id', $customer_role_id)
        ->whereNotIn('username', ['admin', 'user', 'google_user', 'staff', 'customer'])
        ->update(['role_id' => $owner_role_id]);
    }
  }
}
