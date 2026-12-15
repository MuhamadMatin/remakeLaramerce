<?php
namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
  public const TOTAL   = 50000;
  public const WORKERS = 8;
  public const CHUNK   = 1000;

  /**
   * Ensure the 4 default system accounts (admin, owner, staff, customer) exist idempotently.
   */
  public static function seed_default_accounts(): void
  {
    if (! Role::exists()) {
      (new RolePermissionSeeder())->run();
    }
    $total  = 50000;
    $worker = 8;
    $chunk  = 1000;

    $role_ids = Role::pluck('id_role', 'slug')->all();

    $default_accounts = [
      [
        'role_slug'    => 'admin',
        'name'         => 'Admin Laramerce',
        'username'     => 'admin',
        'email'        => 'admin@gmail.com',
        'number_phone' => '081234567890',
        'password'     => 'passwordadmin',
      ],
      [
        'role_slug'    => 'owner',
        'name'         => 'Owner Laramerce',
        'username'     => 'owner',
        'email'        => 'owner@gmail.com',
        'number_phone' => '081255667788',
        'password'     => 'passwordowner',
      ],
      [
        'role_slug'    => 'staff',
        'name'         => 'Staff Laramerce',
        'username'     => 'staff',
        'email'        => 'staff@gmail.com',
        'number_phone' => '081266778899',
        'password'     => 'passwordstaff',
      ],
      [
        'role_slug'    => 'customer',
        'name'         => 'Customer Laramerce',
        'username'     => 'customer',
        'email'        => 'customer@gmail.com',
        'number_phone' => '081277889900',
        'password'     => 'passwordcustomer',
      ],
    ];

    foreach ($default_accounts as $account) {
      $existing = User::withTrashed()
        ->where('username', $account['username'])
        ->orWhere('email', $account['email'])
        ->first();

      $attributes = [
        'role_id'           => $role_ids[$account['role_slug']] ?? null,
        'name'              => $account['name'],
        'username'          => $account['username'],
        'email'             => $account['email'],
        'number_phone'      => $account['number_phone'],
        'email_verified_at' => now(),
        'photo'             => null,
        'password'          => Hash::make($account['password']),
        'provider_auth'     => 'email',
        'id_auth_user'      => null,
        'updated_by'        => 'seeder',
      ];

      if ($existing) {
        if ($existing->trashed()) {
          $existing->restore();
        }
        $existing->update($attributes);
      } else {
        User::create(array_merge($attributes, [
          'id_user'        => Str::orderedUuid()->toString(),
          'remember_token' => Str::random(10),
          'created_by'     => 'seeder',
        ]));
      }
    }
  }

  /**
   * Jalankan 1 worker paralel untuk menyisipkan user customer per batch.
   */
  public static function seed_worker(int $jumlah, ?string $customer_role_id, string $password_hash): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    try {
      for ($i = 0; $i < $jumlah; $i += 10000) {
        $tx_limit = min($i + 10000, $jumlah);

        DB::transaction(function () use ($i, $tx_limit, $customer_role_id, $password_hash) {
          for ($j = $i; $j < $tx_limit; $j += self::CHUNK) {
            $batch = min(self::CHUNK, $tx_limit - $j);
            $rows  = User::factory($batch)->raw([
              'role_id'  => $customer_role_id,
              'password' => $password_hash,
            ]);

            DB::table('users')->insert($rows);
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
    if (! Role::exists()) {
      $this->call(RolePermissionSeeder::class);
    }

    // Buat 4 akun sistem default + 2 akun demo tambahan
    self::seed_default_accounts();

    $customer_role_id = Role::where('slug', 'customer')->value('id_role');

    $extra_demo_accounts = [
      [
        'role_id'       => $customer_role_id,
        'name'          => 'Demo User',
        'username'      => 'user',
        'email'         => 'user@gmail.com',
        'number_phone'  => '081298765432',
        'password'      => Hash::make('passworduser'),
        'provider_auth' => 'email',
        'id_auth_user'  => null,
      ],
      [
        'role_id'       => $customer_role_id,
        'name'          => 'Google User',
        'username'      => 'google_user',
        'email'         => 'google@gmail.com',
        'number_phone'  => '081311223344',
        'password'      => Hash::make('passwordgoogle'),
        'provider_auth' => 'google',
        'id_auth_user'  => '10987654321098765',
      ],
    ];

    foreach ($extra_demo_accounts as $demo) {
      if (! User::withTrashed()->where('username', $demo['username'])->exists()) {
        User::factory()->create($demo);
      }
    }

    $remaining     = max(0, self::TOTAL - 6);
    $password_hash = Hash::make('password');
    $base          = intdiv($remaining, self::WORKERS);
    $remainder     = $remaining % self::WORKERS;
    $tasks         = [];

    for ($w = 0; $w < self::WORKERS; $w++) {
      $jumlah = $base + ($w < $remainder ? 1 : 0);
      if ($jumlah > 0) {
        $tasks[] = static fn() => UserSeeder::seed_worker($jumlah, $customer_role_id, $password_hash);
      }
    }

    Concurrency::run($tasks, 3600);
  }
}
