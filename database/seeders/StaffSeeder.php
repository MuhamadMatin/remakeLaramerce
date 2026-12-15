<?php
namespace Database\Seeders;

use App\Models\Owner;
use App\Models\Role;
use App\Models\Staff;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffSeeder extends Seeder
{
  public const TOTAL = 3020;
  public const CHUNK = 1000;

  /**
   * Ensure the default staff account is assigned to an active store idempotently.
   */
  public static function seed_default_staff(): void
  {
    $staff_user = User::withTrashed()->where('username', 'staff')->first();
    if (! $staff_user) {
      return;
    }

    if ($staff_user->trashed()) {
      $staff_user->restore();
    }

    $owner_user      = User::where('username', 'owner')->first();
    $target_store_id = $owner_user?->owners()->value('store_id') ?? Store::orderBy('created_at', 'asc')->value('id_store');

    if (! $target_store_id) {
      return;
    }

    $existing_staff = Staff::withTrashed()
      ->where('user_id', $staff_user->id_user)
      ->where('store_id', $target_store_id)
      ->first();

    if ($existing_staff) {
      if ($existing_staff->trashed()) {
        $existing_staff->restore();
      }
      $existing_staff->update([
        'is_active'  => true,
        'deleted_by' => null,
        'updated_by' => 'seeder',
      ]);
      return;
    }

    Staff::factory()->create([
      'user_id'   => $staff_user->id_user,
      'store_id'  => $target_store_id,
      'is_active' => true,
    ]);
  }

  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $started_at = microtime(true);

    if (! User::exists()) {
      $this->call(UserSeeder::class);
    }

    if (! Owner::exists()) {
      $this->call(OwnerSeeder::class);
    }

    if (! Store::exists()) {
      $this->call(StoreSeeder::class);
    }

    self::seed_default_staff();

    DB::disableQueryLog();

    $existing_count = Staff::withTrashed()->count();
    $remaining      = max(0, self::TOTAL - $existing_count);

    if ($remaining === 0) {
      $elapsed = round(microtime(true) - $started_at, 2);
      if ($this->command) {
        $this->command->info(sprintf('StaffSeeder: already has %d rows in %.2fs.', $existing_count, $elapsed));
      }
      return;
    }

    $store_ids   = DB::table('stores')->whereNull('deleted_at')->orderBy('id_store')->pluck('id_store')->all();
    $store_count = count($store_ids);

    if ($store_count === 0) {
      return;
    }

    $owner_user_ids = DB::table('owners')->pluck('user_id')->all();
    $staff_user_ids = DB::table('staffs')->pluck('user_id')->all();
    $excluded_map   = array_flip(array_merge($owner_user_ids, $staff_user_ids));

    $candidate_users = DB::table('users')
      ->whereNull('deleted_at')
      ->whereNotIn('username', ['admin', 'owner', 'staff', 'customer', 'user', 'google_user'])
      ->orderBy('id_user')
      ->limit($remaining + count($excluded_map) + 500)
      ->pluck('id_user')
      ->filter(fn(string $user_id) => ! isset($excluded_map[$user_id]))
      ->values()
      ->all();

    $existing_pairs = [];
    foreach (DB::table('staffs')->select('user_id', 'store_id')->get() as $pair) {
      $existing_pairs["{$pair->user_id}:{$pair->store_id}"] = true;
    }

    $rows           = [];
    $assigned_users = [];
    $top_store_cap  = min(500, $store_count);
    $mid_store_cap  = min(2500, $store_count);
    $user_cursor    = 0;
    $user_total     = count($candidate_users);

    if ($user_total === 0) {
      $candidate_users = DB::table('users')
        ->whereNull('deleted_at')
        ->whereNotIn('username', ['admin', 'owner', 'staff', 'customer', 'user', 'google_user'])
        ->limit(5000)
        ->pluck('id_user')
        ->all();
      $user_total = count($candidate_users);
    }

    $attempts     = 0;
    $max_attempts = $remaining * 5;

    while (count($rows) < $remaining && $user_total > 0 && $attempts < $max_attempts) {
      $attempts++;
      $user_id = $candidate_users[$user_cursor % $user_total];
      $user_cursor++;

      $roll = mt_rand(1, 100);
      if ($roll <= 55) {
        $store_id = $store_ids[mt_rand(0, $top_store_cap - 1)];
      } elseif ($roll <= 85) {
        $store_id = $store_ids[mt_rand(0, $mid_store_cap - 1)];
      } else {
        $store_id = $store_ids[mt_rand(0, $store_count - 1)];
      }

      $pair_key = "{$user_id}:{$store_id}";
      if (isset($existing_pairs[$pair_key])) {
        continue;
      }

      $existing_pairs[$pair_key] = true;
      $assigned_users[$user_id]  = true;
      $created_at                = date('Y-m-d H:i:s', time() - mt_rand(0, 365 * 86400));

      $rows[] = [
        'id_staff'   => Str::orderedUuid()->toString(),
        'user_id'    => $user_id,
        'store_id'   => $store_id,
        'is_active'  => mt_rand(1, 100) <= 90 ? 1 : 0,
        'created_at' => $created_at,
        'updated_at' => $created_at,
        'created_by' => 'seeder',
        'updated_by' => 'seeder',
      ];
    }

    if (! empty($rows)) {
      DB::transaction(function () use ($rows) {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
          DB::table('staffs')->insert($chunk);
        }
      });
    }

    $staff_role_id    = Role::where('slug', 'staff')->value('id_role');
    $customer_role_id = Role::where('slug', 'customer')->value('id_role');
    if ($staff_role_id && $customer_role_id && ! empty($assigned_users)) {
      foreach (array_chunk(array_keys($assigned_users), self::CHUNK) as $user_chunk) {
        DB::table('users')
          ->whereIn('id_user', $user_chunk)
          ->where('role_id', $customer_role_id)
          ->update(['role_id' => $staff_role_id]);
      }
    }

    $elapsed = round(microtime(true) - $started_at, 2);
    if ($this->command) {
      $this->command->info(sprintf('StaffSeeder: inserted %d rows (total: %d) in %.2fs.', count($rows), Staff::count(), $elapsed));
    }
  }
}
