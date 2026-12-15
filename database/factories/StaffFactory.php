<?php
namespace Database\Factories;

use App\Models\Staff;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
  protected $model = Staff::class;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $now = date('Y-m-d H:i:s');

    return [
      'id_staff'   => Str::orderedUuid()->toString(),
      'user_id'    => fn () => User::inRandomOrder()->value('id_user') ?? User::factory(),
      'store_id'   => fn () => Store::inRandomOrder()->value('id_store') ?? Store::factory(),
      'is_active'  => 1,
      'created_at' => $now,
      'updated_at' => $now,
      'created_by' => 'seeder',
      'updated_by' => 'seeder',
    ];
  }
}
