<?php
namespace Database\Seeders;

use App\Models\Owner;
use App\Models\Staff;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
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

    Staff::create([
      'id_staff'   => strtotime(now()) . uniqid(),
      'user_id'    => $staff_user->id_user,
      'store_id'   => $target_store_id,
      'is_active'  => true,
      'created_by' => 'seeder',
      'updated_by' => 'seeder',
    ]);
  }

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

    if (! Owner::exists()) {
      $this->call(OwnerSeeder::class);
    }

    self::seed_default_staff();
  }
}
