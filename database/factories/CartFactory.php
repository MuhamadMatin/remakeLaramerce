<?php
namespace Database\Factories;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cart>
 */
class CartFactory extends Factory
{
  protected $model = Cart::class;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $now = date('Y-m-d H:i:s');

    return [
      'id_cart'    => Str::orderedUuid()->toString(),
      'user_id'    => fn () => User::inRandomOrder()->value('id_user') ?? User::factory(),
      'created_at' => $now,
      'updated_at' => $now,
      'created_by' => 'seeder',
      'updated_by' => 'seeder',
    ];
  }
}
