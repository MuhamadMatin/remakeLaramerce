<?php
namespace Database\Seeders;

use App\Models\Owner;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OwnerSeeder extends Seeder
{
  public const TOTAL = 16666;

  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    if (! User::exists()) {
      $this->call(UserSeeder::class);
    }

    DB::disableQueryLog();

    $chunk         = 1000;
    $owner_user_id = User::where('username', 'owner')->value('id_user');
    $user_ids      = User::whereNotIn('username', ['admin', 'user', 'google_user', 'owner', 'staff', 'customer'])
      ->pluck('id_user')
      ->all();
    $user_count = count($user_ids);
    $user_index = 0;
    $rows       = [];

    DB::transaction(function () use ($chunk, $owner_user_id, $user_ids, $user_count, &$user_index, &$rows) {
      for ($i = 0; $i < self::TOTAL; $i++) {
        if ($i === 0 && $owner_user_id) {
          $user_id = $owner_user_id;
        } elseif ($user_count > 0) {
          $user_id = $user_ids[$user_index % $user_count];
          $user_index++;
        } else {
          $user_id = $owner_user_id;
        }

        $rows[] = Owner::factory()->raw([
          'user_id'  => $user_id,
          'store_id' => null,
        ]);

        if (count($rows) >= $chunk) {
          DB::table('owners')->insert($rows);
          $rows = [];
        }
      }

      if (! empty($rows)) {
        DB::table('owners')->insert($rows);
      }
    });

    // Sinkronkan owner to user
    $owner_role_id    = Role::where('slug', 'owner')->value('id_role');
    $customer_role_id = Role::where('slug', 'customer')->value('id_role');

    if ($owner_role_id && $customer_role_id) {
      DB::table('users')->whereIn('id_user', DB::table('owners')->select('user_id'))
        ->where('role_id', $customer_role_id)
        ->whereNotIn('username', ['admin', 'user', 'google_user', 'staff', 'customer'])
        ->update(['role_id' => $owner_role_id]);
    }
  }
}
