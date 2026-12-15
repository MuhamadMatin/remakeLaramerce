<?php
namespace Database\Seeders;

use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutSeeder extends Seeder
{
  public const TOTAL = 1000;
  public const CHUNK = 250;

  /**
   * Seed 1,000 realistic checkout records with consistent items and optional vouchers.
   */
  public function run(): void
  {
    DB::disableQueryLog();

    $demo_customer = User::where('username', 'customer')->first();
    $users         = User::select(['id_user', 'name', 'number_phone', 'email'])
      ->limit(200)->get();

    if ($demo_customer && ! $users->contains('id_user', $demo_customer->id_user)) {
      $users->prepend($demo_customer);
    }

    $variants = ProductVariant::select([
      'id_product_variant',
      'product_id',
      'name',
      'color',
      'size',
      'sku',
      'price',
      'stock',
    ])->with([
      'product:id_product,name,store_id',
      'primary_image:id_product_image,product_variant_id,image_path',
    ])
      ->where('is_variant_active', true)->where('stock', '>', 0)
      ->limit(500)->get()
      ->filter(fn(ProductVariant $variant) => $variant->product !== null)
      ->values();

    if ($users->isEmpty() || $variants->isEmpty()) {
      if ($this->command) {
        $this->command->warn('CheckoutSeeder dilewati karena data users atau product_variants belum tersedia.');
      }
      return;
    }

    $user_ids = $users->pluck('id_user')->all();

    $addresses_by_user = UserAddress::select([
      'id_user_address',
      'user_id',
      'address',
      'zip_code',
      'label',
      'is_primary',
    ])->whereIn('user_id', $user_ids)->orderByDesc('is_primary')
      ->get()->groupBy('user_id');

    $carts_by_user = Cart::whereIn('user_id', $user_ids)
      ->pluck('id_cart', 'user_id');

    $vouchers = Voucher::select([
      'id_voucher',
      'code',
      'discount_type',
      'discount_value',
      'max_discount',
    ])->where('is_active', true)->limit(200)->get();

    $shipping_methods = [
      ['id' => 'regular', 'cost' => 0],
      ['id' => 'express', 'cost' => 15],
      ['id' => 'same_day', 'cost' => 30],
    ];
    $payment_methods = ['bank_transfer', 'ewallet', 'card'];
    $statuses        = ['new', 'processing', 'shipped', 'delivered', 'canceled'];
    $year            = date('Y');
    $variant_count   = $variants->count();
    $user_count      = $users->count();
    $voucher_count   = $vouchers->count();

    $checkouts_rows         = [];
    $checkout_items_rows    = [];
    $checkout_vouchers_rows = [];

    for ($i = 1; $i <= self::TOTAL; $i++) {
      if ($i <= 10 && $demo_customer) {
        $user = $demo_customer;
      } else {
        $user = $users->get(($i - 1) % $user_count);
      }

      $address        = $addresses_by_user->get($user->id_user)?->first();
      $source         = mt_rand(1, 100) <= 25 ? 'buy_now' : 'cart';
      $status         = $statuses[mt_rand(0, count($statuses) - 1)];
      $shipping       = $shipping_methods[mt_rand(0, count($shipping_methods) - 1)];
      $shipping_cost  = $shipping['cost'];
      $payment_method = $payment_methods[mt_rand(0, count($payment_methods) - 1)];
      $payment_status = match ($status) {
        'new'      => 'unpaid',
        'canceled' => mt_rand(0, 1) === 1 ? 'refunded' : 'unpaid',
        default    => 'paid',
      };

      $created_at  = now()->subDays(mt_rand(0, 90))->subMinutes(mt_rand(0, 1439))->format('Y-m-d H:i:s');
      $id_checkout = Str::orderedUuid()->toString();
      $item_total  = $source === 'buy_now' ? 1 : min(mt_rand(1, 4), $variant_count);

      $used_variant_indexes   = [];
      $subtotal               = 0;
      $product_discount_total = 0;

      for ($j = 0; $j < $item_total; $j++) {
        $variant_index = mt_rand(0, $variant_count - 1);
        $attempts      = 0;
        while (isset($used_variant_indexes[$variant_index]) && $attempts < 10) {
          $variant_index = ($variant_index + 1) % $variant_count;
          $attempts++;
        }
        $used_variant_indexes[$variant_index] = true;

        $variant    = $variants->get($variant_index);
        $qty        = mt_rand(1, 3);
        $price_unit = $variant->price;

        $discount_unit = 0;
        if (mt_rand(1, 100) <= 30 && $price_unit > 0) {
          $discount_percent = mt_rand(5, 20);
          $discount_unit    = round($price_unit * ($discount_percent / 100), 2);
        }

        $final_price_unit = round(max(0, $price_unit - $discount_unit), 2);
        $item_subtotal    = round($final_price_unit * $qty, 2);

        $subtotal               += round($price_unit * $qty, 2);
        $product_discount_total += round($discount_unit * $qty, 2);

        $checkout_items_rows[] = [
          'id_checkout_item'   => Str::orderedUuid()->toString(),
          'checkout_id'        => $id_checkout,
          'product_variant_id' => $variant->id_product_variant,
          'product_id'         => $variant->product_id,
          'store_id'           => $variant->product?->store_id,
          'product_name'       => $variant->product?->name ?? $variant->name,
          'variant_name'       => $variant->name,
          'color'              => $variant->color,
          'size'               => $variant->size,
          'sku'                => $variant->sku,
          'image_path'         => $variant->primary_image?->image_path,
          'qty'                => $qty,
          'price_unit'         => $price_unit,
          'discount_unit'      => $discount_unit,
          'final_price_unit'   => $final_price_unit,
          'subtotal'           => $item_subtotal,
          'created_at'         => $created_at,
          'updated_at'         => $created_at,
          'created_by'         => 'seeder',
          'updated_by'         => 'seeder',
        ];
      }

      $subtotal_after_product_discount = max(0, $subtotal - $product_discount_total);
      $voucher_discount_total          = 0;

      if ($voucher_count > 0 && $subtotal_after_product_discount > 0 && mt_rand(1, 100) <= 30) {
        $voucher = $vouchers->get(mt_rand(0, $voucher_count - 1));

        if ($voucher->discount_type === 'percentage') {
          $discount_amount = round($subtotal_after_product_discount * (min(max($voucher->discount_value, 0), 100) / 100), 2);
          if ($voucher->max_discount !== null && $voucher->max_discount > 0) {
            $discount_amount = min($discount_amount, $voucher->max_discount);
          }
        } else {
          $discount_amount = round($voucher->discount_value, 2);
        }

        $discount_amount = round(min($subtotal_after_product_discount, max(0, $discount_amount)), 2);

        if ($discount_amount > 0) {
          $voucher_discount_total   = $discount_amount;
          $checkout_vouchers_rows[] = [
            'id_checkout_voucher' => Str::orderedUuid()->toString(),
            'checkout_id'         => $id_checkout,
            'voucher_id'          => $voucher->id_voucher,
            'code'                => $voucher->code,
            'discount_amount'     => $discount_amount,
            'created_at'          => $created_at,
            'updated_at'          => $created_at,
            'created_by'          => 'seeder',
            'updated_by'          => 'seeder',
          ];
        }
      }

      $total_price = round(max(0, $subtotal - $product_discount_total - $voucher_discount_total) + $shipping_cost, 2);

      $checkouts_rows[] = [
        'id_checkout'            => $id_checkout,
        'checkout_code'          => sprintf('ORD-%s-%06d', $year, $i),
        'user_id'                => $user->id_user,
        'user_address_id'        => $address?->id_user_address,
        'cart_id'                => $source === 'cart' ? $carts_by_user->get($user->id_user) : null,
        'source'                 => $source,
        'recipient_name'         => $user->name,
        'recipient_phone'        => $user->number_phone,
        'recipient_email'        => $user->email,
        'shipping_address'       => $address?->address ?? 'Jl. Sudirman No. 10, Jakarta Pusat',
        'shipping_zip_code'      => $address?->zip_code ?? '10220',
        'shipping_label'         => $address?->label ?? 'home',
        'shipping_method'        => $shipping['id'],
        'shipping_cost'          => $shipping_cost,
        'payment_method'         => $payment_method,
        'payment_status'         => $payment_status,
        'subtotal'               => round($subtotal, 2),
        'product_discount_total' => round($product_discount_total, 2),
        'voucher_discount_total' => round($voucher_discount_total, 2),
        'total_price'            => $total_price,
        'status'                 => $status,
        'notes'                  => null,
        'created_at'             => $created_at,
        'updated_at'             => $created_at,
        'created_by'             => 'seeder',
        'updated_by'             => 'seeder',
      ];
    }

    DB::transaction(function () use ($checkouts_rows, $checkout_items_rows, $checkout_vouchers_rows) {
      foreach (array_chunk($checkouts_rows, self::CHUNK) as $chunk) {
        DB::table('checkouts')->insert($chunk);
      }

      foreach (array_chunk($checkout_items_rows, self::CHUNK) as $chunk) {
        DB::table('checkout_items')->insert($chunk);
      }

      foreach (array_chunk($checkout_vouchers_rows, self::CHUNK) as $chunk) {
        DB::table('checkout_vouchers')->insert($chunk);
      }
    });

    if ($this->command) {
      $this->command->info(sprintf(
        'Seeded %d checkouts, %d checkout items, and %d checkout vouchers.',
        count($checkouts_rows),
        count($checkout_items_rows),
        count($checkout_vouchers_rows)
      ));
    }
  }
}
