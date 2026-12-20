<?php
namespace Database\Seeders;

use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CheckoutSeeder extends Seeder
{
  /**
   * Jalankan 1 worker paralel untuk menyisipkan checkouts, checkout_items, dan checkout_vouchers.
   */
  public static function seed_worker(int $start_seq, int $jumlah, string $year): void
  {
    DB::disableQueryLog();
    Schema::disableForeignKeyConstraints();

    $is_mysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    if ($is_mysql) {
      DB::statement('SET UNIQUE_CHECKS = 0');
    }

    try {
      $demo_customer = DB::table('users')
        ->where('username', 'customer')
        ->whereNull('deleted_at')
        ->select('id_user', 'name', 'number_phone', 'email')
        ->first();

      // Prioritaskan user yang memiliki cart agar relasi cart_id realistis
      $cart_rows = DB::table('carts')
        ->whereNull('deleted_at')
        ->select('id_cart', 'user_id')
        ->limit(8000)
        ->get();

      $carts_by_user = [];
      $cart_user_ids = [];
      foreach ($cart_rows as $cart_row) {
        if (! isset($carts_by_user[$cart_row->user_id])) {
          $carts_by_user[$cart_row->user_id] = $cart_row->id_cart;
          $cart_user_ids[]                   = $cart_row->user_id;
        }
      }

      $users_by_id = [];
      foreach (array_chunk($cart_user_ids, 1000) as $user_chunk) {
        $batch_users = DB::table('users')
          ->whereNull('deleted_at')
          ->whereIn('id_user', $user_chunk)
          ->select('id_user', 'name', 'number_phone', 'email')
          ->get();

        foreach ($batch_users as $user_row) {
          $users_by_id[$user_row->id_user] = $user_row;
        }
      }

      if (count($users_by_id) < 15000) {
        $extra_users = DB::table('users')
          ->whereNull('deleted_at')
          ->select('id_user', 'name', 'number_phone', 'email')
          ->limit(15000)
          ->get();

        foreach ($extra_users as $user_row) {
          if (! isset($users_by_id[$user_row->id_user])) {
            $users_by_id[$user_row->id_user] = $user_row;
          }
          if (count($users_by_id) >= 15000) {
            break;
          }
        }
      }

      if ($demo_customer) {
        $users_by_id[$demo_customer->id_user] = $demo_customer;
      }

      $users      = array_values($users_by_id);
      $user_ids   = array_keys($users_by_id);
      $user_count = count($users);

      if ($user_count === 0) {
        return;
      }

      $addresses_by_user = [];
      foreach (array_chunk($user_ids, 1000) as $user_chunk) {
        $addr_rows = DB::table('user_addresses')
          ->whereNull('deleted_at')
          ->whereIn('user_id', $user_chunk)
          ->orderByDesc('is_primary')
          ->select('id_user_address', 'user_id', 'address', 'zip_code', 'label')
          ->get();

        foreach ($addr_rows as $addr_row) {
          if (! isset($addresses_by_user[$addr_row->user_id])) {
            $addresses_by_user[$addr_row->user_id] = $addr_row;
          }
        }
      }

      $variant_rows = DB::table('product_variants as pv')
        ->join('products as p', 'p.id_product', '=', 'pv.product_id')
        ->whereNull('pv.deleted_at')
        ->whereNull('p.deleted_at')
        ->where('pv.is_variant_active', 1)
        ->where('pv.stock', '>', 0)
        ->select([
          'pv.id_product_variant',
          'pv.product_id',
          'pv.name as variant_name',
          'pv.color',
          'pv.size',
          'pv.sku',
          'pv.price',
          'p.name as product_name',
          'p.store_id',
        ])
        ->limit(10000)
        ->get()
        ->all();

      $variant_count = count($variant_rows);
      if ($variant_count === 0) {
        return;
      }

      $variant_ids    = array_map(fn (object $variant) => $variant->id_product_variant, $variant_rows);
      $primary_images = [];
      foreach (array_chunk($variant_ids, 1000) as $variant_chunk) {
        $img_rows = DB::table('product_images')
          ->whereNull('deleted_at')
          ->where('is_primary', 1)
          ->whereIn('product_variant_id', $variant_chunk)
          ->select('product_variant_id', 'image_path')
          ->get();

        foreach ($img_rows as $img_row) {
          if (! isset($primary_images[$img_row->product_variant_id])) {
            $primary_images[$img_row->product_variant_id] = $img_row->image_path;
          }
        }
      }

      foreach ($variant_rows as $variant_row) {
        $variant_row->image_path = $primary_images[$variant_row->id_product_variant] ?? null;
      }

      $vouchers = DB::table('vouchers')
        ->whereNull('deleted_at')
        ->where('is_active', 1)
        ->select('id_voucher', 'code', 'discount_type', 'discount_value', 'max_discount', 'is_stackable')
        ->limit(1500)
        ->get()
        ->all();

      $voucher_count      = count($vouchers);
      $stackable_vouchers = array_values(array_filter($vouchers, fn (object $voucher) => (int) $voucher->is_stackable === 1));
      $stackable_count    = count($stackable_vouchers);

      // Pool bobot distribusi tidak seragam (dirampingkan mayoritas 1-2 item)
      $cart_item_pool   = [1, 1, 1, 1, 2, 2, 2, 2, 3, 4];
      $qty_pool         = [1, 1, 1, 1, 1, 1, 2, 2, 3, 4, 5];
      $voucher_qty_pool = [0, 0, 0, 0, 0, 0, 1, 1, 1, 2];

      $top_user_cap = min(2000, $user_count);
      $mid_user_cap = min(8000, $user_count);
      $top_var_cap  = min(500, $variant_count);
      $mid_var_cap  = min(3000, $variant_count);
      $popular_vch_cap = min(250, $voucher_count);

      // Rentang tanggal 12 bulan dengan bobot musiman tidak seragam
      $now_ts         = time();
      $anchor_ts      = strtotime(date('Y-m-15 12:00:00', $now_ts));
      $month_windows  = [];
      for ($m = 0; $m < 12; $m++) {
        if ($m === 0) {
          $month_start = strtotime(date('Y-m-01 00:00:00', $now_ts));
          $month_end   = $now_ts;
        } else {
          $target_ts   = strtotime("-{$m} months", $anchor_ts);
          $month_start = strtotime(date('Y-m-01 00:00:00', $target_ts));
          $month_end   = strtotime(date('Y-m-t 23:59:59', $target_ts));
        }
        $month_windows[$m] = [$month_start, max($month_start, $month_end)];
      }

      $month_weights = [14, 13, 11, 10, 9, 8, 8, 7, 6, 5, 5, 4];
      $month_pool    = [];
      foreach ($month_weights as $month_idx => $weight) {
        for ($w = 0; $w < $weight; $w++) {
          $month_pool[] = $month_idx;
        }
      }
      $month_pool_max = count($month_pool) - 1;

      for ($offset = 0; $offset < $jumlah; $offset += 2000) {
        $batch_limit            = min($offset + 2000, $jumlah);
        $checkouts_rows         = [];
        $checkout_items_rows    = [];
        $checkout_vouchers_rows = [];

        for ($i = $offset; $i < $batch_limit; $i++) {
          $seq = $start_seq + $i;

          if ($i < 20 && $start_seq <= 2000 && $demo_customer) {
            $user = $demo_customer;
          } else {
            $user_roll = mt_rand(1, 100);
            if ($user_roll <= 55) {
              $user_idx = mt_rand(0, $top_user_cap - 1);
            } elseif ($user_roll <= 85) {
              $user_idx = mt_rand(0, $mid_user_cap - 1);
            } else {
              $user_idx = mt_rand(0, $user_count - 1);
            }
            $user = $users[$user_idx];
          }

          $address = $addresses_by_user[$user->id_user] ?? null;
          $cart_id = $carts_by_user[$user->id_user] ?? null;
          $source  = ($cart_id !== null && mt_rand(1, 100) <= 82) ? 'cart' : 'buy_now';

          // Status: 52% delivered, 18% shipped, 12% processing, 8% new, 10% canceled
          $status_roll = mt_rand(1, 100);
          if ($status_roll <= 52) {
            $status = 'delivered';
          } elseif ($status_roll <= 70) {
            $status = 'shipped';
          } elseif ($status_roll <= 82) {
            $status = 'processing';
          } elseif ($status_roll <= 90) {
            $status = 'new';
          } else {
            $status = 'canceled';
          }

          // Pengiriman: 68% regular, 24% express, 8% same_day
          $ship_roll = mt_rand(1, 100);
          if ($ship_roll <= 68) {
            $shipping_method = 'regular';
            $shipping_cost   = 0;
          } elseif ($ship_roll <= 92) {
            $shipping_method = 'express';
            $shipping_cost   = 15;
          } else {
            $shipping_method = 'same_day';
            $shipping_cost   = 30;
          }

          // Pembayaran: 48% ewallet, 34% bank_transfer, 18% card
          $pay_roll = mt_rand(1, 100);
          if ($pay_roll <= 48) {
            $payment_method = 'ewallet';
          } elseif ($pay_roll <= 82) {
            $payment_method = 'bank_transfer';
          } else {
            $payment_method = 'card';
          }

          $payment_status = match ($status) {
            'new'      => 'unpaid',
            'canceled' => mt_rand(1, 100) <= 60 ? 'refunded' : 'unpaid',
            default    => 'paid',
          };

          $chosen_month = $month_pool[mt_rand(0, $month_pool_max)];
          [$win_start, $win_end] = $month_windows[$chosen_month];
          $created_at            = date('Y-m-d H:i:s', mt_rand($win_start, $win_end));
          $id_checkout           = Str::orderedUuid()->toString();

          $item_total = $source === 'buy_now'
            ? 1
            : min($variant_count, $cart_item_pool[mt_rand(0, count($cart_item_pool) - 1)]);

          $used_variants          = [];
          $subtotal               = 0;
          $product_discount_total = 0;

          for ($j = 0; $j < $item_total; $j++) {
            $var_roll = mt_rand(1, 100);
            if ($var_roll <= 50) {
              $var_idx = mt_rand(0, $top_var_cap - 1);
            } elseif ($var_roll <= 85) {
              $var_idx = mt_rand(0, $mid_var_cap - 1);
            } else {
              $var_idx = mt_rand(0, $variant_count - 1);
            }

            $attempts = 0;
            while (isset($used_variants[$var_idx]) && $attempts < 10) {
              $var_idx = ($var_idx + 1) % $variant_count;
              $attempts++;
            }
            $used_variants[$var_idx] = true;

            $variant    = $variant_rows[$var_idx];
            $qty        = $qty_pool[mt_rand(0, count($qty_pool) - 1)];
            $price_unit = (float) $variant->price;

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
              'store_id'           => $variant->store_id,
              'product_name'       => $variant->product_name ?? $variant->variant_name,
              'variant_name'       => $variant->variant_name,
              'color'              => $variant->color,
              'size'               => $variant->size,
              'sku'                => $variant->sku,
              'image_path'         => $variant->image_path,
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

          if ($voucher_count > 0 && $subtotal_after_product_discount > 0) {
            $target_vouchers = $voucher_qty_pool[mt_rand(0, count($voucher_qty_pool) - 1)];
            $used_vouchers   = [];

            for ($v = 0; $v < $target_vouchers; $v++) {
              $remaining_bill = max(0, $subtotal_after_product_discount - $voucher_discount_total);
              if ($remaining_bill <= 0) {
                break;
              }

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

              if ($voucher->discount_type === 'percentage') {
                $discount_amount = round($remaining_bill * (min(max((float) $voucher->discount_value, 0), 100) / 100), 2);
                if ($voucher->max_discount !== null && (float) $voucher->max_discount > 0) {
                  $discount_amount = min($discount_amount, (float) $voucher->max_discount);
                }
              } else {
                $discount_amount = round((float) $voucher->discount_value, 2);
              }

              $discount_amount = round(min($remaining_bill, max(0, $discount_amount)), 2);

              if ($discount_amount > 0) {
                $voucher_discount_total   += $discount_amount;
                $checkout_vouchers_rows[]  = [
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
          }

          $total_price = round(max(0, $subtotal - $product_discount_total - $voucher_discount_total) + $shipping_cost, 2);

          $checkouts_rows[] = [
            'id_checkout'            => $id_checkout,
            'checkout_code'          => sprintf('ORD-%s-%07d', $year, $seq),
            'user_id'                => $user->id_user,
            'user_address_id'        => $address?->id_user_address,
            'cart_id'                => $source === 'cart' ? $cart_id : null,
            'source'                 => $source,
            'recipient_name'         => $user->name,
            'recipient_phone'        => $user->number_phone,
            'recipient_email'        => $user->email,
            'shipping_address'       => $address?->address ?? 'Jl. Sudirman No. 10, Jakarta Pusat',
            'shipping_zip_code'      => $address?->zip_code ?? '10220',
            'shipping_label'         => $address?->label ?? 'home',
            'shipping_method'        => $shipping_method,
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
          foreach (array_chunk($checkouts_rows, 1000) as $chunk) {
            DB::table('checkouts')->insert($chunk);
          }

          foreach (array_chunk($checkout_items_rows, 1000) as $chunk) {
            DB::table('checkout_items')->insert($chunk);
          }

          foreach (array_chunk($checkout_vouchers_rows, 1000) as $chunk) {
            DB::table('checkout_vouchers')->insert($chunk);
          }
        });
      }
    } finally {
      if ($is_mysql) {
        DB::statement('SET UNIQUE_CHECKS = 1');
      }
      Schema::enableForeignKeyConstraints();
    }
  }

  /**
   * Seed 1,000,000 checkouts (~1.74M checkout_items & ~420k checkout_vouchers) via 8 workers.
   */
  public function run(): void
  {
    if (! User::exists()) {
      $this->call(UserSeeder::class);
    }

    if (! ProductVariant::exists()) {
      $this->call(ProductVariantSeeder::class);
    }

    DB::disableQueryLog();

    $total     = 1000000;
    $workers   = 8;
    $year      = date('Y');
    $is_mysql  = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    $start_seq = 1;

    $checkouts_indexes = [
      ['deleted_at', 'user_id', 'created_at'],
      ['deleted_at', 'status', 'created_at'],
    ];
    $checkout_items_indexes = [
      ['checkout_id', 'deleted_at'],
      ['store_id', 'deleted_at', 'checkout_id'],
    ];
    $checkout_vouchers_indexes = [
      ['checkout_id', 'deleted_at'],
      ['voucher_id', 'deleted_at'],
    ];

    // Nonaktifkan sementara index non-FK & fulltext agar insert 1 juta checkout lebih cepat
    if ($is_mysql) {
      Schema::table('checkouts', function (Blueprint $table) use ($checkouts_indexes) {
        foreach ($checkouts_indexes as $columns) {
          if (Schema::hasIndex('checkouts', $columns)) {
            $table->dropIndex($columns);
          }
        }
        if (Schema::hasIndex('checkouts', ['checkout_code', 'recipient_name'], 'fulltext')) {
          $table->dropFullText(['checkout_code', 'recipient_name']);
        }
      });

      Schema::table('checkout_items', function (Blueprint $table) use ($checkout_items_indexes) {
        foreach ($checkout_items_indexes as $columns) {
          if (Schema::hasIndex('checkout_items', $columns)) {
            $table->dropIndex($columns);
          }
        }
      });

      Schema::table('checkout_vouchers', function (Blueprint $table) use ($checkout_vouchers_indexes) {
        foreach ($checkout_vouchers_indexes as $columns) {
          if (Schema::hasIndex('checkout_vouchers', $columns)) {
            $table->dropIndex($columns);
          }
        }
      });
    }

    $base      = intdiv($total, $workers);
    $remainder = $total % $workers;
    $offset    = 0;
    $tasks     = [];

    for ($w = 0; $w < $workers; $w++) {
      $jumlah = $base + ($w < $remainder ? 1 : 0);
      if ($jumlah > 0) {
        $worker_start_seq = $start_seq + $offset;
        $tasks[]          = static fn () => CheckoutSeeder::seed_worker($worker_start_seq, $jumlah, $year);
        $offset          += $jumlah;
      }
    }

    try {
      Concurrency::run($tasks, 3600);
    } finally {
      if ($is_mysql) {
        Schema::table('checkouts', function (Blueprint $table) use ($checkouts_indexes) {
          foreach ($checkouts_indexes as $columns) {
            if (! Schema::hasIndex('checkouts', $columns)) {
              $table->index($columns);
            }
          }
          if (! Schema::hasIndex('checkouts', ['checkout_code', 'recipient_name'], 'fulltext')) {
            $table->fullText(['checkout_code', 'recipient_name']);
          }
        });

        Schema::table('checkout_items', function (Blueprint $table) use ($checkout_items_indexes) {
          foreach ($checkout_items_indexes as $columns) {
            if (! Schema::hasIndex('checkout_items', $columns)) {
              $table->index($columns);
            }
          }
        });

        Schema::table('checkout_vouchers', function (Blueprint $table) use ($checkout_vouchers_indexes) {
          foreach ($checkout_vouchers_indexes as $columns) {
            if (! Schema::hasIndex('checkout_vouchers', $columns)) {
              $table->index($columns);
            }
          }
        });

        // Sinkronkan used_count pada tabel vouchers sesuai jumlah pemakaian di checkout_vouchers
        DB::statement('
          UPDATE vouchers v
          JOIN (
            SELECT voucher_id, COUNT(*) AS total_used
            FROM checkout_vouchers
            WHERE deleted_at IS NULL AND voucher_id IS NOT NULL
            GROUP BY voucher_id
          ) cv ON cv.voucher_id = v.id_voucher
          SET v.used_count = cv.total_used
        ');
      }
    }
  }
}
