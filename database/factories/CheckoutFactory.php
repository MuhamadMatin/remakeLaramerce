<?php
namespace Database\Factories;

use App\Models\Checkout;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Checkout>
 */
class CheckoutFactory extends Factory
{
  protected $model = Checkout::class;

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

    $sources          = ['cart', 'buy_now'];
    $shipping_options = [
      'regular'  => 0,
      'express'  => 15,
      'same_day' => 30,
    ];
    $shipping_method  = array_rand($shipping_options);
    $shipping_cost    = $shipping_options[$shipping_method];
    $payment_methods  = ['bank_transfer', 'ewallet', 'card'];
    $statuses         = ['new', 'processing', 'shipped', 'delivered', 'canceled'];
    $status           = $statuses[array_rand($statuses)];

    $payment_status = match ($status) {
      'new'      => 'unpaid',
      'canceled' => 'refunded',
      default    => 'paid',
    };

    $subtotal               = mt_rand(50, 500) * 1000;
    $product_discount_total = 0;
    $voucher_discount_total = 0;
    $total_price            = $subtotal + $shipping_cost;

    return [
      'id_checkout'            => Str::orderedUuid()->toString(),
      'checkout_code'          => sprintf('ORD-%s-%04d%s', date('Y'), $seq, strtoupper(Str::random(4))),
      'user_id'                => fn () => User::inRandomOrder()->value('id_user') ?? User::factory(),
      'user_address_id'        => fn (array $attributes) => UserAddress::where('user_id', $attributes['user_id'])->value('id_user_address'),
      'cart_id'                => null,
      'source'                 => $sources[array_rand($sources)],
      'recipient_name'         => fn (array $attributes) => User::where('id_user', $attributes['user_id'])->value('name') ?? 'Customer',
      'recipient_phone'        => fn (array $attributes) => User::where('id_user', $attributes['user_id'])->value('number_phone') ?? '081234567890',
      'recipient_email'        => fn (array $attributes) => User::where('id_user', $attributes['user_id'])->value('email') ?? 'customer@laramerce.test',
      'shipping_address'       => fn (array $attributes) => $attributes['user_address_id']
        ? (UserAddress::where('id_user_address', $attributes['user_address_id'])->value('address') ?? 'Jl. Sudirman No. 10, Jakarta Pusat')
        : 'Jl. Sudirman No. 10, Jakarta Pusat',
      'shipping_zip_code'      => fn (array $attributes) => $attributes['user_address_id']
        ? UserAddress::where('id_user_address', $attributes['user_address_id'])->value('zip_code')
        : '10220',
      'shipping_label'         => fn (array $attributes) => $attributes['user_address_id']
        ? UserAddress::where('id_user_address', $attributes['user_address_id'])->value('label')
        : 'home',
      'shipping_method'        => $shipping_method,
      'shipping_cost'          => $shipping_cost,
      'payment_method'         => $payment_methods[array_rand($payment_methods)],
      'payment_status'         => $payment_status,
      'subtotal'               => $subtotal,
      'product_discount_total' => $product_discount_total,
      'voucher_discount_total' => $voucher_discount_total,
      'total_price'            => $total_price,
      'status'                 => $status,
      'notes'                  => null,
      'created_at'             => $now,
      'updated_at'             => $now,
      'created_by'             => 'seeder',
      'updated_by'             => 'seeder',
    ];
  }
}
