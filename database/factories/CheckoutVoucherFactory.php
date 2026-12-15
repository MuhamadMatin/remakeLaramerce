<?php
namespace Database\Factories;

use App\Models\Checkout;
use App\Models\CheckoutVoucher;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CheckoutVoucher>
 */
class CheckoutVoucherFactory extends Factory
{
  protected $model = CheckoutVoucher::class;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $now = date('Y-m-d H:i:s');

    return [
      'id_checkout_voucher' => Str::orderedUuid()->toString(),
      'checkout_id'         => fn () => Checkout::inRandomOrder()->value('id_checkout') ?? Checkout::factory(),
      'voucher_id'          => fn () => Voucher::inRandomOrder()->value('id_voucher') ?? Voucher::factory(),
      'code'                => fn (array $attributes) => Voucher::where('id_voucher', $attributes['voucher_id'])->value('code') ?? 'PROMO',
      'discount_amount'     => mt_rand(5, 50) * 1000,
      'created_at'          => $now,
      'updated_at'          => $now,
      'created_by'          => 'seeder',
      'updated_by'          => 'seeder',
    ];
  }
}
