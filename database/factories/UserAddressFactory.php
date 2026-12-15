<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserAddress>
 */
class UserAddressFactory extends Factory
{
  protected $model = UserAddress::class;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $now     = date('Y-m-d H:i:s');
    $streets = [
      'Jl. Sudirman', 'Jl. Thamrin', 'Jl. Gatot Subroto', 'Jl. Ahmad Yani', 'Jl. Diponegoro',
      'Jl. Merdeka', 'Jl. Asia Afrika', 'Jl. Braga', 'Jl. Malioboro', 'Jl. Pemuda',
      'Jl. Veteran', 'Jl. Pahlawan', 'Jl. Gajah Mada', 'Jl. Hayam Wuruk', 'Jl. Imam Bonjol',
      'Jl. Kartini', 'Jl. Soekarno Hatta', 'Jl. Hasanuddin', 'Jl. Teuku Umar', 'Jl. Rasuna Said',
    ];
    $cities = [
      'Jakarta Selatan', 'Jakarta Pusat', 'Bandung', 'Surabaya', 'Yogyakarta',
      'Semarang', 'Medan', 'Makassar', 'Denpasar', 'Malang',
      'Tangerang', 'Bekasi', 'Depok', 'Bogor', 'Palembang',
      'Balikpapan', 'Banjarmasin', 'Solo', 'Batam', 'Pekanbaru',
    ];
    $labels = ['home', 'office', 'apartment', 'main'];

    $street = $streets[array_rand($streets)];
    $city   = $cities[array_rand($cities)];

    return [
      'id_user_address' => Str::orderedUuid()->toString(),
      'address'         => "{$street} No. " . rand(1, 200) . ", {$city}",
      'zip_code'        => (string) rand(10000, 99999),
      'province_id'     => (string) rand(1, 38),
      'subdistrict_id'  => (string) rand(1, 7000),
      'city_id'         => (string) rand(1, 500),
      'is_primary'      => true,
      'label'           => $labels[array_rand($labels)],
      'user_id'         => fn () => User::inRandomOrder()->value('id_user') ?? User::factory(),
      'created_at'      => $now,
      'updated_at'      => $now,
      'created_by'      => 'seeder',
      'updated_by'      => 'seeder',
    ];
  }
}
