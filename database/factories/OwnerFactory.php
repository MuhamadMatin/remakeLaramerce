<?php
namespace Database\Factories;

use App\Models\Owner;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Owner>
 */
class OwnerFactory extends Factory
{
  protected $model = Owner::class;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $now = date('Y-m-d H:i:s');

    return [
      'id_owner'   => Str::orderedUuid()->toString(),
      'user_id'    => fn()    => User::inRandomOrder()->value('id_user') ?? User::factory(),
      'store_id'   => fn()   => Store::inRandomOrder()->value('id_store') ?? Store::factory(),
      'created_at' => $now,
      'updated_at' => $now,
      'created_by' => 'seeder',
      'updated_by' => 'seeder',
    ];
  }
}
