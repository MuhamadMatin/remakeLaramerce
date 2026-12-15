<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
  protected $model = User::class;

  protected static ?string $password = null;

  protected static int $sequence = 0;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    static::$sequence++;
    $seq = static::$sequence;
    $now = date('Y-m-d H:i:s');

    $first_names = [
      'Adi', 'Agus', 'Ahmad', 'Aisyah', 'Aldi', 'Alif', 'Amalia', 'Andi', 'Angga', 'Anisa',
      'Arif', 'Ayu', 'Bagas', 'Bagus', 'Bambang', 'Bayu', 'Bima', 'Budi', 'Cahya', 'Citra',
      'Daffa', 'Dani', 'Dedi', 'Dewi', 'Dimas', 'Dina', 'Dwi', 'Eka', 'Eko', 'Fajar',
      'Farhan', 'Fikri', 'Fitri', 'Galih', 'Gita', 'Hadi', 'Hana', 'Hendra', 'Ilham', 'Indah',
      'Indra', 'Intan', 'Irfan', 'Joko', 'Kartika', 'Kevin', 'Kurnia', 'Lestari', 'Lina', 'Lukman',
      'Maya', 'Mega', 'Mila', 'Nadia', 'Nanda', 'Nisa', 'Nugroho', 'Nur', 'Putra', 'Putri',
      'Rafi', 'Rahma', 'Raka', 'Rama', 'Rani', 'Ratna', 'Reza', 'Rian', 'Rina', 'Riska',
      'Rizki', 'Rizky', 'Sari', 'Satria', 'Siti', 'Sri', 'Surya', 'Tari', 'Taufik', 'Tiara',
      'Tri', 'Wahyu', 'Wati', 'Wawan', 'Wulan', 'Yoga', 'Yudi', 'Yulia', 'Yusuf', 'Zahra',
    ];
    $last_names = [
      'Adriansyah', 'Anggraini', 'Budiman', 'Cahyadi', 'Darmawan', 'Fauzi', 'Firmansyah', 'Gunawan',
      'Hakim', 'Halim', 'Handayani', 'Haryanto', 'Hidayat', 'Irawan', 'Iskandar', 'Kurniawan',
      'Kusuma', 'Lestari', 'Mahendra', 'Maulana', 'Mulyadi', 'Nugraha', 'Nugroho', 'Oktaviani',
      'Pangestu', 'Permana', 'Permata', 'Prabowo', 'Pradana', 'Prakoso', 'Prasetyo', 'Pratama',
      'Purnama', 'Purwanto', 'Puspita', 'Putra', 'Raharjo', 'Rahmawati', 'Ramadhan', 'Ramadhani',
      'Santoso', 'Saputra', 'Saputri', 'Setiawan', 'Setyawan', 'Siregar', 'Subagyo', 'Sudrajat',
      'Suharto', 'Sulaiman', 'Supriyadi', 'Suryadi', 'Susanto', 'Susilo', 'Utama', 'Utami',
      'Wibowo', 'Wicaksono', 'Widodo', 'Wijaya', 'Wijayanto', 'Wulandari', 'Yulianto', 'Zulkarnain',
    ];

    $first         = $first_names[array_rand($first_names)];
    $last          = $last_names[array_rand($last_names)];
    $tag           = getmypid() . '_' . $seq . '_' . strtolower(Str::random(3));
    $is_google     = ($seq % 10) < 3;
    $provider_auth = $is_google ? 'google' : 'email';
    $id_auth_user  = $is_google ? ('10' . str_pad((string) ((getmypid() * 100000) + $seq), 13, '0', STR_PAD_LEFT)) : null;

    return [
      'id_user'           => Str::orderedUuid()->toString(),
      'role_id'           => fn () => Role::where('slug', 'customer')->value('id_role'),
      'name'              => "{$first} {$last}",
      'username'          => strtolower($first) . '_' . strtolower($last) . '_' . $tag,
      'email'             => 'user_' . $tag . '@laramerce.test',
      'number_phone'      => '08' . str_pad((string) rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT),
      'email_verified_at' => $now,
      'photo'             => null,
      'password'          => static::$password ??= Hash::make('password'),
      'provider_auth'     => $provider_auth,
      'id_auth_user'      => $id_auth_user,
      'remember_token'    => null,
      'created_at'        => $now,
      'updated_at'        => $now,
      'created_by'        => 'seeder',
      'updated_by'        => 'seeder',
    ];
  }

  /**
   * Assign a specific role by slug.
   */
  public function with_role(string $role_slug): static
  {
    return $this->state(fn (array $attributes) => [
      'role_id' => Role::where('slug', $role_slug)->value('id_role'),
    ]);
  }

  /**
   * Assign the administrator role.
   */
  public function admin(): static
  {
    return $this->with_role('admin');
  }

  /**
   * Assign the owner role.
   */
  public function owner(): static
  {
    return $this->with_role('owner');
  }

  /**
   * Assign the staff role.
   */
  public function staff(): static
  {
    return $this->with_role('staff');
  }

  /**
   * Assign the customer role.
   */
  public function customer(): static
  {
    return $this->with_role('customer');
  }

  /**
   * Indicate that the model's email address should be unverified.
   */
  public function unverified(): static
  {
    return $this->state(fn (array $attributes) => [
      'email_verified_at' => null,
    ]);
  }

  /**
   * Indicate that the user authenticated with Google.
   */
  public function google(): static
  {
    return $this->state(fn (array $attributes) => [
      'provider_auth' => 'google',
      'id_auth_user'  => '10' . str_pad((string) rand(1000000000, 9999999999), 13, '0', STR_PAD_LEFT),
    ]);
  }

  /**
   * Indicate that the user authenticated with Email.
   */
  public function email(): static
  {
    return $this->state(fn (array $attributes) => [
      'provider_auth' => 'email',
      'id_auth_user'  => null,
    ]);
  }
}
