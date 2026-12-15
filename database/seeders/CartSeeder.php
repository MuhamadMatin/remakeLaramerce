<?php
namespace Database\Seeders;

use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CartSeeder extends Seeder
{
  public const TOTAL_CARTS = 8000;
  public const FLUSH_EVERY = 500;
  public const CHUNK       = 1000;

  /**
   * Seed carts, cart_items, and cart_vouchers (>= 5,000 rows each) incrementally.
   */
  public function run(): void
  {
    $started_at = microtime(true);

    if (! User::exists()) {
      $this->call(UserSeeder::class);
    }

    if (! ProductVariant::exists()) {
      $this->call(ProductVariantSeeder::class);
    }

    if (! Voucher::exists()) {
      $this->call(VoucherSeeder::class);
    }

    DB::disableQueryLog();

    $existing_carts_count = DB::table('carts')->count();
    $remaining_carts      = max(0, self::TOTAL_CARTS - $existing_carts_count);

    $variants = DB::table('product_variants')
      ->whereNull('deleted_at')
      ->where('is_variant_active', 1)
      ->where('stock', '>', 0)
      ->select('id_product_variant', 'price')
      ->limit(5000)
      ->get()
      ->all();

    $vouchers = DB::table('vouchers')
      ->whereNull('deleted_at')
      ->where('is_active', 1)
      ->select('id_voucher', 'is_stackable')
      ->limit(1500)
      ->get()
      ->all();

    $variant_count = count($variants);
    $voucher_count = count($vouchers);

    if ($variant_count === 0) {
      if ($this->command) {
        $this->command->warn('CartSeeder dilewati karena product_variants belum tersedia.');
      }
      return;
    }

    $stackable_vouchers = array_values(array_filter($vouchers, fn (object $voucher) => (int) $voucher->is_stackable === 1));
    $stackable_count    = count($stackable_vouchers);

    $existing_cart_users = array_flip(DB::table('carts')->pluck('user_id')->all());
    $demo_customer_id    = DB::table('users')->where('username', 'customer')->value('id_user');

    $candidate_users = [];
    if ($demo_customer_id && ! isset($existing_cart_users[$demo_customer_id])) {
      $candidate_users[]                      = $demo_customer_id;
      $existing_cart_users[$demo_customer_id] = true;
    }

    if ($remaining_carts > count($candidate_users)) {
      $user_pool = DB::table('users')
        ->whereNull('deleted_at')
        ->orderBy('id_user')
        ->limit($remaining_carts + count($existing_cart_users) + 500)
        ->pluck('id_user')
        ->all();

      foreach ($user_pool as $user_id) {
        if (isset($existing_cart_users[$user_id])) {
          continue;
        }
        $existing_cart_users[$user_id] = true;
        $candidate_users[]             = $user_id;
        if (count($candidate_users) >= $remaining_carts) {
          break;
        }
      }
    }

    // Bobot tidak seragam untuk jumlah item & voucher per cart
    $item_count_pool    = [1, 1, 1, 1, 2, 2, 2, 3, 3, 4, 5];
    $qty_pool           = [1, 1, 1, 1, 1, 1, 2, 2, 3, 4, 5];
    $voucher_count_pool = [0, 0, 0, 1, 1, 1, 1, 1, 2, 2];
    $popular_var_cap    = min(500, $variant_count);
    $popular_vch_cap    = min(250, $voucher_count);

    $carts_rows         = [];
    $cart_items_rows    = [];
    $cart_vouchers_rows = [];
    $total_carts        = 0;
    $total_items        = 0;
    $total_vouchers     = 0;
    $now_ts             = time();

    Schema::disableForeignKeyConstraints();

    try {
      foreach ($candidate_users as $index => $user_id) {
        $days_ago   = mt_rand(1, 100) <= 65 ? mt_rand(0, 30) : mt_rand(31, 90);
        $created_at = date('Y-m-d H:i:s', $now_ts - ($days_ago * 86400) - mt_rand(0, 86399));
        $id_cart    = Str::orderedUuid()->toString();

        $carts_rows[] = [
          'id_cart'    => $id_cart,
          'user_id'    => $user_id,
          'created_at' => $created_at,
          'updated_at' => $created_at,
          'created_by' => 'seeder',
          'updated_by' => 'seeder',
        ];

        $target_items  = min($variant_count, $item_count_pool[mt_rand(0, count($item_count_pool) - 1)]);
        $used_variants = [];

        for ($j = 0; $j < $target_items; $j++) {
          $var_idx = mt_rand(1, 100) <= 50
            ? mt_rand(0, $popular_var_cap - 1)
            : mt_rand(0, $variant_count - 1);

          $attempts = 0;
          while (isset($used_variants[$var_idx]) && $attempts < 10) {
            $var_idx = ($var_idx + 1) % $variant_count;
            $attempts++;
          }
          if (isset($used_variants[$var_idx])) {
            continue;
          }
          $used_variants[$var_idx] = true;

          $variant = $variants[$var_idx];
          $qty     = $qty_pool[mt_rand(0, count($qty_pool) - 1)];

          $cart_items_rows[] = [
            'id_cart_item'       => Str::orderedUuid()->toString(),
            'cart_id'            => $id_cart,
            'product_variant_id' => $variant->id_product_variant,
            'is_selected'        => ($target_items === 1 || mt_rand(1, 100) <= 82) ? 1 : 0,
            'qty'                => $qty,
            'price_unit'         => (int) $variant->price,
            'created_at'         => $created_at,
            'updated_at'         => $created_at,
            'created_by'         => 'seeder',
            'updated_by'         => 'seeder',
          ];
        }

        if ($voucher_count > 0) {
          $target_vouchers = $voucher_count_pool[mt_rand(0, count($voucher_count_pool) - 1)];
          $used_vouchers   = [];

          for ($v = 0; $v < $target_vouchers; $v++) {
            if ($v > 0 && $stackable_count > 0) {
              $voucher = $stackable_vouchers[mt_rand(0, $stackable_count - 1)];
            } else {
              $v_idx   = mt_rand(1, 100) <= 50
                ? mt_rand(0, $popular_vch_cap - 1)
                : mt_rand(0, $voucher_count - 1);
              $voucher = $vouchers[$v_idx];
            }

            if (isset($used_vouchers[$voucher->id_voucher])) {
              continue;
            }
            $used_vouchers[$voucher->id_voucher] = true;

            $cart_vouchers_rows[] = [
              'id_cart_voucher' => Str::orderedUuid()->toString(),
              'cart_id'         => $id_cart,
              'voucher_id'      => $voucher->id_voucher,
              'created_at'      => $created_at,
              'updated_at'      => $created_at,
              'created_by'      => 'seeder',
              'updated_by'      => 'seeder',
            ];
          }
        }

        if (count($carts_rows) >= self::FLUSH_EVERY || $index === count($candidate_users) - 1) {
          $total_carts    += count($carts_rows);
          $total_items    += count($cart_items_rows);
          $total_vouchers += count($cart_vouchers_rows);

          DB::transaction(function () use ($carts_rows, $cart_items_rows, $cart_vouchers_rows) {
            foreach (array_chunk($carts_rows, self::CHUNK) as $chunk) {
              DB::table('carts')->insert($chunk);
            }
            foreach (array_chunk($cart_items_rows, self::CHUNK) as $chunk) {
              DB::table('cart_items')->insert($chunk);
            }
            foreach (array_chunk($cart_vouchers_rows, self::CHUNK) as $chunk) {
              DB::table('cart_vouchers')->insert($chunk);
            }
          });

          $carts_rows         = [];
          $cart_items_rows    = [];
          $cart_vouchers_rows = [];
        }
      }
    } finally {
      Schema::enableForeignKeyConstraints();
    }

    $elapsed = round(microtime(true) - $started_at, 2);
    if ($this->command) {
      $this->command->info(sprintf(
        'CartSeeder: inserted %d carts, %d cart_items, %d cart_vouchers (total carts: %d) in %.2fs.',
        $total_carts,
        $total_items,
        $total_vouchers,
        Cart::count(),
        $elapsed
      ));
    }
  }
}
