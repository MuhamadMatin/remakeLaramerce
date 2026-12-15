<?php
namespace App\Helpers;

use App\Models\Cart;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class DiscountHelper
{
  /**
   * Build query for active product discount campaigns at the given timestamp.
   */
  public static function active_product_discounts_query(?Carbon $now = null): Builder
  {
    $current_time = $now ?? now();

    return ProductDiscount::query()
      ->where('is_active', true)
      ->where('start_date', '<=', $current_time)
      ->where('end_date', '>=', $current_time);
  }

  /**
   * Build query for active vouchers at the given timestamp.
   */
  public static function active_vouchers_query(?Carbon $now = null): Builder
  {
    $current_time = $now ?? now();

    return Voucher::query()
      ->where('is_active', true)
      ->where('start_date', '<=', $current_time)
      ->where('end_date', '>=', $current_time);
  }

  /**
   * Resolve the single best active product discount for a product variant.
   * When multiple active campaigns overlap, the largest nominal deduction wins.
   */
  public static function resolve_variant_discount(ProductVariant $product_variant, ?Carbon $now = null): array
  {
    $current_time = $now ?? now();
    $base_price   = ($product_variant->price ?? 0);
    $product_variant->loadMissing(['product', 'discount_product_variants.product_discount']);
    $product_store_id = $product_variant->product?->store_id;

    $best_discount = null;
    $best_amount   = 0.0;

    foreach ($product_variant->discount_product_variants as $discount_product_variant) {
      $product_discount = $discount_product_variant->product_discount;
      if (! $product_discount || ! $product_discount->is_active || $product_discount->deleted_at !== null) {
        continue;
      }

      if (! $product_discount->start_date || ! $product_discount->end_date) {
        continue;
      }

      if ($product_discount->start_date->gt($current_time) || $product_discount->end_date->lt($current_time)) {
        continue;
      }

      // Pastikan campaign toko hanya berlaku pada produk milik toko tersebut
      if ($product_discount->store_id !== null && $product_discount->store_id !== $product_store_id) {
        continue;
      }

      $candidate_amount = self::calculate_discount_amount(
        $base_price,
        $product_discount->discount_type,
        $product_discount->discount_value,
        null
      );

      $is_better = $candidate_amount > $best_amount
        || (
        $candidate_amount === $best_amount
        && $candidate_amount > 0
        && $best_discount !== null
        && $product_discount->start_date->gt($best_discount->start_date)
      );

      if ($is_better) {
        $best_amount   = $candidate_amount;
        $best_discount = $product_discount;
      }
    }

    if ($best_discount === null || $best_amount <= 0) {
      return [
        'base_price'      => round($base_price, 2),
        'discount_amount' => 0.0,
        'final_price'     => round($base_price, 2),
        'active_discount' => null,
      ];
    }

    return [
      'base_price'      => round($base_price, 2),
      'discount_amount' => round($best_amount, 2),
      'final_price'     => round(max(0, $base_price - $best_amount), 2),
      'active_discount' => [
        'id_product_discount' => $best_discount->id_product_discount,
        'name'                => $best_discount->name,
        'discount_type'       => $best_discount->discount_type,
        'discount_value'      => $best_discount->discount_value,
        'store_id'            => $best_discount->store_id,
        'start_date'          => $best_discount->start_date?->toIso8601String(),
        'end_date'            => $best_discount->end_date?->toIso8601String(),
      ],
    ];
  }

  /**
   * Fetch all currently active vouchers with available usage quota for display.
   */
  public static function get_available_vouchers(?Carbon $now = null): array
  {
    $fetch_vouchers = function (Carbon $current_time): array {
      $vouchers = self::active_vouchers_query($current_time)
        ->select([
          'id_voucher', 'store_id', 'code', 'name', 'description',
          'discount_type', 'discount_value', 'min_purchase', 'max_discount',
          'max_apply', 'used_count', 'is_stackable', 'end_date',
        ])
        ->with([
          'store:id_store,name',
          'voucher_categories:id_voucher_category,voucher_id,category_id',
          'voucher_categories.category:id_category,name',
        ])
        ->where(function ($query) {
          $query->whereNull('max_apply')
            ->orWhereColumn('used_count', '<', 'max_apply');
        })
        ->orderByRaw('CASE WHEN store_id IS NULL THEN 0 ELSE 1 END ASC')
        ->orderBy('end_date', 'asc')
        ->get();

      return $vouchers->map(function (Voucher $voucher) {
        $categories = $voucher->voucher_categories
          ->map(fn ($voucher_category) => $voucher_category->category)
          ->filter()
          ->map(fn ($category) => [
            'id_category' => $category->id_category,
            'name'        => $category->name,
          ])
          ->values()
          ->all();

        return [
          'id_voucher'     => $voucher->id_voucher,
          'code'           => $voucher->code,
          'name'           => $voucher->name,
          'description'    => $voucher->description,
          'scope'          => $voucher->store_id === null ? 'platform' : 'store',
          'store_id'       => $voucher->store_id,
          'store_name'     => $voucher->store?->name,
          'categories'     => $categories,
          'discount_type'  => $voucher->discount_type,
          'discount_value' => $voucher->discount_value,
          'min_purchase'   => $voucher->min_purchase,
          'max_discount'   => $voucher->max_discount !== null ? $voucher->max_discount : null,
          'is_stackable'   => $voucher->is_stackable,
          'end_date'       => $voucher->end_date?->toIso8601String(),
        ];
      })->values()->all();
    };

    if ($now === null) {
      return Cache::remember('storefront.available_vouchers', 300, fn () => $fetch_vouchers(now()));
    }

    return $fetch_vouchers($now);
  }

  /**
   * Validate whether a voucher code can be applied to an authenticated user's cart.
   */
  public static function validate_voucher_for_cart(Cart $cart, string $voucher_code, ?Carbon $now = null): array
  {
    $current_time = $now ?? now();

    $cart->loadMissing([
      'items.product_variant.images',
      'items.product_variant.product.category',
      'items.product_variant.product.store',
      'items.product_variant.discount_product_variants.product_discount',
      'cart_vouchers.voucher',
    ]);

    $priced_items     = self::build_priced_items_from_cart($cart, $current_time);
    $applied_vouchers = $cart->cart_vouchers->pluck('voucher')->filter()->values();

    return self::validate_voucher_against_state($priced_items, $applied_vouchers, $voucher_code, $current_time);
  }

  /**
   * Validate whether a voucher code can be simulated on a guest's localStorage cart.
   */
  public static function validate_voucher_for_guest(
    array $guest_items,
    array $applied_codes,
    string $voucher_code,
    ?Carbon $now = null
  ): array {
    $current_time     = $now ?? now();
    $priced_items     = self::build_priced_items_from_guest($guest_items, $current_time);
    $applied_vouchers = self::load_vouchers_by_codes($applied_codes);

    return self::validate_voucher_against_state($priced_items, $applied_vouchers, $voucher_code, $current_time);
  }

  /**
   * Calculate full cart pricing summary for an authenticated user's DB cart.
   */
  public static function calculate_cart_summary(Cart $cart, ?Carbon $now = null): array
  {
    $current_time = $now ?? now();

    $cart->loadMissing([
      'items.product_variant.images',
      'items.product_variant.product.category',
      'items.product_variant.product.store',
      'items.product_variant.discount_product_variants.product_discount',
      'cart_vouchers.voucher.voucher_categories.category',
      'cart_vouchers.voucher.store',
    ]);

    $priced_items    = self::build_priced_items_from_cart($cart, $current_time);
    $voucher_entries = $cart->cart_vouchers
      ->filter(fn($cart_voucher) => $cart_voucher->voucher !== null)
      ->map(fn($cart_voucher) => [
        'id_cart_voucher' => $cart_voucher->id_cart_voucher,
        'voucher'         => $cart_voucher->voucher,
      ])
      ->values();

    return self::calculate_summary_from_state($priced_items, $voucher_entries, $current_time);
  }

  /**
   * Calculate read-only cart summary for guest localStorage items and voucher codes.
   */
  public static function calculate_guest_cart_summary(
    array $guest_items,
    array $voucher_codes = [],
    ?Carbon $now = null
  ): array {
    $current_time    = $now ?? now();
    $priced_items    = self::build_priced_items_from_guest($guest_items, $current_time);
    $vouchers        = self::load_vouchers_by_codes($voucher_codes);
    $voucher_entries = $vouchers->map(fn(Voucher $voucher) => [
      'id_cart_voucher' => null,
      'voucher'         => $voucher,
    ])->values();

    return self::calculate_summary_from_state($priced_items, $voucher_entries, $current_time);
  }

  /**
   * Core voucher validator shared by authenticated carts and guest previews.
   */
  private static function validate_voucher_against_state(
    array $priced_items,
    Collection $applied_vouchers,
    string $voucher_code,
    Carbon $current_time
  ): array {
    $normalized_code = strtoupper(trim($voucher_code));

    if ($normalized_code === '') {
      return [
        'valid'   => false,
        'message' => 'Kode voucher tidak boleh kosong.',
        'voucher' => null,
      ];
    }

    // Pakai where biasa agar unique index vouchers.code langsung terpakai
    $voucher = Voucher::with([
      'voucher_categories:id_voucher_category,voucher_id,category_id',
      'voucher_categories.category:id_category,name',
      'store:id_store,name',
    ])
      ->where('code', $normalized_code)
      ->first();

    if (! $voucher) {
      return [
        'valid'   => false,
        'message' => 'Kode voucher tidak ditemukan.',
        'voucher' => null,
      ];
    }

    $basic_error = self::check_voucher_availability($voucher, $current_time);
    if ($basic_error !== null) {
      return [
        'valid'   => false,
        'message' => $basic_error,
        'voucher' => null,
      ];
    }

    // Cek duplikasi voucher
    $already_applied = $applied_vouchers->contains(function (Voucher $applied_voucher) use ($voucher) {
      return $applied_voucher->id_voucher === $voucher->id_voucher;
    });

    if ($already_applied) {
      return [
        'valid'   => false,
        'message' => 'Voucher sudah diterapkan di keranjang.',
        'voucher' => null,
      ];
    }

    // Validasi aturan stacking multi-voucher
    if ($applied_vouchers->isNotEmpty()) {
      if (! $voucher->is_stackable) {
        return [
          'valid'   => false,
          'message' => 'Voucher ini tidak dapat digabung dengan voucher lain.',
          'voucher' => null,
        ];
      }

      $has_non_stackable = $applied_vouchers->contains(function (Voucher $applied_voucher) {
        return ! $applied_voucher->is_stackable;
      });

      if ($has_non_stackable) {
        return [
          'valid'   => false,
          'message' => 'Voucher yang sedang aktif tidak dapat digabung dengan voucher lain.',
          'voucher' => null,
        ];
      }

      if ($voucher->store_id === null) {
        $has_platform_voucher = $applied_vouchers->contains(function (Voucher $applied_voucher) {
          return $applied_voucher->store_id === null;
        });

        if ($has_platform_voucher) {
          return [
            'valid'   => false,
            'message' => 'Maksimal 1 voucher platform dapat digunakan bersamaan.',
            'voucher' => null,
          ];
        }
      } else {
        $has_same_store_voucher = $applied_vouchers->contains(function (Voucher $applied_voucher) use ($voucher) {
          return $applied_voucher->store_id === $voucher->store_id;
        });

        if ($has_same_store_voucher) {
          return [
            'valid'   => false,
            'message' => 'Maksimal 1 voucher per toko dapat digunakan bersamaan.',
            'voucher' => null,
          ];
        }
      }
    }

    $selected_items = array_values(array_filter($priced_items, fn($item) => $item['is_selected']));

    if (empty($selected_items)) {
      return [
        'valid'   => false,
        'message' => 'Pilih minimal satu barang terlebih dahulu.',
        'voucher' => null,
      ];
    }

    $eligible_items = self::filter_eligible_items($selected_items, $voucher);
    if (empty($eligible_items)) {
      return [
        'valid'   => false,
        'message' => 'Voucher tidak berlaku untuk produk, toko, atau kategori yang dipilih.',
        'voucher' => null,
      ];
    }

    $eligible_subtotal = array_sum(array_column($eligible_items, 'line_subtotal'));
    if ($voucher->min_purchase > 0 && $eligible_subtotal < $voucher->min_purchase) {
      return [
        'valid'   => false,
        'message' => 'Minimal belanja untuk voucher ini belum terpenuhi.',
        'voucher' => null,
      ];
    }

    return [
      'valid'   => true,
      'message' => null,
      'voucher' => $voucher,
    ];
  }

  /**
   * Core summary calculator shared by authenticated carts and guest previews.
   */
  private static function calculate_summary_from_state(
    array $priced_items,
    Collection $voucher_entries,
    Carbon $current_time
  ): array {
    $selected_items = array_values(array_filter($priced_items, fn($item) => $item['is_selected']));

    $selected_count                  = count($selected_items);
    $subtotal_before_discount        = array_sum(array_column($selected_items, 'line_base_subtotal'));
    $product_discount_total          = array_sum(array_column($selected_items, 'line_product_discount_total'));
    $subtotal_after_product_discount = array_sum(array_column($selected_items, 'line_subtotal'));

    // Sisa nominal per item terpilih setelah diskon produk
    $remaining_by_item = [];
    foreach ($selected_items as $selected_item) {
      $remaining_by_item[$selected_item['id_cart_item']] = $selected_item['line_subtotal'];
    }

    // Urutkan: voucher toko dihitung terlebih dahulu, lalu voucher platform
    $ordered_voucher_entries = $voucher_entries
      ->filter(fn($entry) => ($entry['voucher'] ?? null) instanceof Voucher)
      ->sortBy(fn($entry) => $entry['voucher']->store_id === null ? 1 : 0)
      ->values();

    $applied_vouchers       = [];
    $voucher_discount_total = 0.0;
    $used_platform_slot     = false;
    $used_store_slots       = [];
    $has_valid_voucher      = false;
    $locked_non_stackable   = false;

    foreach ($ordered_voucher_entries as $voucher_entry) {
      /** @var Voucher $voucher */
      $voucher      = $voucher_entry['voucher'];
      $category_ids = $voucher->voucher_categories->pluck('category_id')->all();
      $categories   = $voucher->voucher_categories
        ->map(fn($voucher_category) => $voucher_category->category)
        ->filter()
        ->map(fn($category) => [
          'id_category' => $category->id_category,
          'name'        => $category->name,
        ])
        ->values()
        ->all();

      $invalid_reason  = self::check_voucher_availability($voucher, $current_time);
      $discount_amount = 0.0;

      if ($invalid_reason === null) {
        if ($locked_non_stackable || ($has_valid_voucher && ! $voucher->is_stackable)) {
          $invalid_reason = 'Voucher tidak dapat digabung dengan voucher lain.';
        } elseif ($voucher->store_id === null && $used_platform_slot) {
          $invalid_reason = 'Maksimal 1 voucher platform dapat digunakan bersamaan.';
        } elseif ($voucher->store_id !== null && in_array($voucher->store_id, $used_store_slots, true)) {
          $invalid_reason = 'Maksimal 1 voucher per toko dapat digunakan bersamaan.';
        } elseif (empty($selected_items)) {
          $invalid_reason = 'Pilih minimal satu barang terlebih dahulu.';
        } else {
          $eligible_items = self::filter_eligible_items($selected_items, $voucher);

          if (empty($eligible_items)) {
            $invalid_reason = 'Tidak ada barang terpilih yang memenuhi syarat toko/kategori voucher.';
          } else {
            $eligible_base_subtotal = array_sum(array_column($eligible_items, 'line_subtotal'));

            if ($voucher->min_purchase > 0 && $eligible_base_subtotal < $voucher->min_purchase) {
              $invalid_reason = 'Minimal belanja untuk voucher ini belum terpenuhi.';
            } else {
              $eligible_remaining = 0.0;
              foreach ($eligible_items as $eligible_item) {
                $eligible_remaining += $remaining_by_item[$eligible_item['id_cart_item']] ?? 0.0;
              }

              $discount_amount = self::calculate_discount_amount(
                $eligible_remaining,
                $voucher->discount_type,
                $voucher->discount_value,
                $voucher->max_discount !== null ? $voucher->max_discount : null
              );

              self::deduct_remaining_proportionally($remaining_by_item, $eligible_items, $discount_amount);

              $voucher_discount_total += $discount_amount;
              $has_valid_voucher       = true;

              if (! $voucher->is_stackable) {
                $locked_non_stackable = true;
              }

              if ($voucher->store_id === null) {
                $used_platform_slot = true;
              } else {
                $used_store_slots[] = $voucher->store_id;
              }
            }
          }
        }
      }

      $applied_vouchers[] = [
        'id_cart_voucher' => $voucher_entry['id_cart_voucher'],
        'id_voucher'      => $voucher->id_voucher,
        'code'            => $voucher->code,
        'name'            => $voucher->name,
        'scope'           => $voucher->store_id === null ? 'platform' : 'store',
        'store_id'        => $voucher->store_id,
        'store_name'      => $voucher->store?->name,
        'category_ids'    => $category_ids,
        'categories'      => $categories,
        'discount_type'   => $voucher->discount_type,
        'discount_value'  => $voucher->discount_value,
        'min_purchase'    => $voucher->min_purchase,
        'max_discount'    => $voucher->max_discount !== null ? $voucher->max_discount : null,
        'is_stackable'    => $voucher->is_stackable,
        'discount_amount' => round($discount_amount, 2),
        'is_valid'        => $invalid_reason === null,
        'invalid_reason'  => $invalid_reason,
      ];
    }

    $total_discount = $product_discount_total + $voucher_discount_total;
    $grand_total    = max(0, $subtotal_after_product_discount - $voucher_discount_total);

    return [
      'items'            => $priced_items,
      'applied_vouchers' => $applied_vouchers,
      'summary'          => [
        'selected_count'                  => $selected_count,
        'subtotal_before_discount'        => round($subtotal_before_discount, 2),
        'product_discount_total'          => round($product_discount_total, 2),
        'subtotal_after_product_discount' => round($subtotal_after_product_discount, 2),
        'voucher_discount_total'          => round($voucher_discount_total, 2),
        'total_discount'                  => round($total_discount, 2),
        'grand_total'                     => round($grand_total, 2),
      ],
    ];
  }

  /**
   * Build enriched cart item list from an authenticated user's DB cart.
   */
  private static function build_priced_items_from_cart(Cart $cart, Carbon $current_time): array
  {
    $raw_entries = [];

    foreach ($cart->items as $cart_item) {
      if (! $cart_item->product_variant) {
        continue;
      }

      $raw_entries[] = [
        'id_cart_item'    => $cart_item->id_cart_item,
        'cart_id'         => $cart_item->cart_id,
        'product_variant' => $cart_item->product_variant,
        'qty'             => $cart_item->qty,
        'is_selected'     => $cart_item->is_selected,
      ];
    }

    return self::build_priced_items_from_entries($raw_entries, $current_time);
  }

  /**
   * Build enriched cart item list from guest localStorage payload without DB writes.
   */
  private static function build_priced_items_from_guest(array $guest_items, Carbon $current_time): array
  {
    $variant_ids = array_values(array_unique(array_filter(array_map(
      fn($item) => isset($item['product_variant_id']) ? $item['product_variant_id'] : null,
      $guest_items
    ))));

    if (empty($variant_ids)) {
      return [];
    }

    $variants_by_id = ProductVariant::select([
      'id_product_variant', 'product_id', 'name', 'slug', 'price', 'stock',
    ])->with([
      'images' => function ($query) {
        $query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
          ->orderByDesc('is_primary')
          ->limit(1);
      },
      'product:id_product,name,slug,store_id,category_id',
      'product.category:id_category,name',
      'product.store:id_store,name',
      'discount_product_variants:id_discount_product_variant,product_discount_id,product_variant_id',
      'discount_product_variants.product_discount:id_product_discount,store_id,name,discount_type,discount_value,is_active,start_date,end_date,deleted_at',
    ])->whereIn('id_product_variant', $variant_ids)->get()->keyBy('id_product_variant');

    $raw_entries = [];

    foreach ($guest_items as $guest_item) {
      $variant_id = isset($guest_item['product_variant_id']) ? $guest_item['product_variant_id'] : '';
      $variant    = $variants_by_id->get($variant_id);

      if (! $variant) {
        continue;
      }

      $raw_entries[] = [
        'id_cart_item'    => $variant->id_product_variant,
        'cart_id'         => null,
        'product_variant' => $variant,
        'qty'             => max(1, ($guest_item['qty'] ?? 1)),
        'is_selected'     => array_key_exists('is_selected', $guest_item) ? $guest_item['is_selected'] : true,
      ];
    }

    return self::build_priced_items_from_entries($raw_entries, $current_time);
  }

  /**
   * Normalize variant entries with real-time product discount calculation.
   */
  private static function build_priced_items_from_entries(array $raw_entries, Carbon $current_time): array
  {
    $priced_items = [];

    foreach ($raw_entries as $entry) {
      /** @var ProductVariant $variant */
      $variant      = $entry['product_variant'];
      $product      = $variant->product;
      $discount_res = self::resolve_variant_discount($variant, $current_time);
      $qty          = $entry['qty'];

      $primary_image = $variant->images->firstWhere('is_primary', true)?->image_path ?? $variant->images->first()?->image_path ?? $variant->image_path ?? '';

      $base_price_unit       = $discount_res['base_price'];
      $product_discount_unit = $discount_res['discount_amount'];
      $final_price_unit      = $discount_res['final_price'];

      $priced_items[] = [
        'id_cart_item'                => $entry['id_cart_item'],
        'cart_id'                     => $entry['cart_id'],
        'product_variant_id'          => $variant->id_product_variant,
        'is_selected'                 => $entry['is_selected'],
        'qty'                         => $qty,
        'name'                        => $product?->name ?? $variant->name ?? 'Product',
        'variant_name'                => $variant->name ?? '',
        'color'                       => $variant->color ?? null,
        'size'                        => $variant->size ?? null,
        'slug'                        => $product?->slug ?? $variant->slug ?? '',
        'image'                       => $primary_image,
        'stock'                       => ($variant->stock ?? 0),
        'store_id'                    => $product?->store_id,
        'store_name'                  => $product?->store?->name,
        'category_id'                 => $product?->category_id,
        'category_name'               => $product?->category?->name,
        'base_price_unit'             => $base_price_unit,
        'product_discount_unit'       => $product_discount_unit,
        'final_price_unit'            => $final_price_unit,
        'line_base_subtotal'          => round($base_price_unit * $qty, 2),
        'line_product_discount_total' => round($product_discount_unit * $qty, 2),
        'line_subtotal'               => round($final_price_unit * $qty, 2),
        'active_product_discount'     => $discount_res['active_discount'],
      ];
    }

    return $priced_items;
  }

  /**
   * Load vouchers by uppercase code list preserving unique entries.
   */
  private static function load_vouchers_by_codes(array $voucher_codes): Collection
  {
    $normalized_codes = array_values(array_unique(array_filter(array_map(
      fn($code) => strtoupper(trim($code)),
      $voucher_codes
    ))));

    if (empty($normalized_codes)) {
      return collect();
    }

    $vouchers = Voucher::with([
      'voucher_categories:id_voucher_category,voucher_id,category_id',
      'voucher_categories.category:id_category,name',
      'store:id_store,name',
    ])
      ->whereIn('code', $normalized_codes)
      ->get()
      ->keyBy(fn (Voucher $voucher) => strtoupper($voucher->code));

    $ordered = collect();
    foreach ($normalized_codes as $code) {
      if ($vouchers->has($code)) {
        $ordered->push($vouchers->get($code));
      }
    }

    return $ordered;
  }

  /**
   * Validate voucher active flag, date window, and global usage quota.
   */
  private static function check_voucher_availability(Voucher $voucher, Carbon $current_time): ?string
  {
    if (! $voucher->is_active || $voucher->deleted_at !== null) {
      return 'Voucher sedang tidak aktif.';
    }

    if (! $voucher->start_date || ! $voucher->end_date) {
      return 'Periode voucher tidak valid.';
    }

    if ($voucher->start_date->gt($current_time)) {
      return 'Voucher belum memasuki masa berlaku.';
    }

    if ($voucher->end_date->lt($current_time)) {
      return 'Masa berlaku voucher sudah berakhir.';
    }

    if ($voucher->max_apply !== null && $voucher->used_count >= $voucher->max_apply) {
      return 'Kuota voucher sudah habis.';
    }

    return null;
  }

  /**
   * Filter selected items that match a voucher's store and category constraints.
   */
  private static function filter_eligible_items(array $selected_items, Voucher $voucher): array
  {
    $voucher->loadMissing(['voucher_categories']);
    $allowed_category_ids = $voucher->voucher_categories->pluck('category_id')->all();

    return array_values(array_filter($selected_items, function ($item) use ($voucher, $allowed_category_ids) {
      if ($voucher->store_id !== null && $item['store_id'] !== $voucher->store_id) {
        return false;
      }

      if (! empty($allowed_category_ids) && ! in_array($item['category_id'], $allowed_category_ids, true)) {
        return false;
      }

      return true;
    }));
  }

  /**
   * Compute discount nominal for percentage or fixed type with optional max cap.
   */
  private static function calculate_discount_amount(
    float $eligible_amount,
    string $discount_type,
    float $discount_value,
    ?float $max_discount
  ): float {
    if ($eligible_amount <= 0 || $discount_value <= 0) {
      return 0.0;
    }

    if ($discount_type === 'percentage') {
      $clamped_percent = min(max($discount_value, 0), 100);
      $amount          = round($eligible_amount * ($clamped_percent / 100), 2);

      if ($max_discount !== null && $max_discount > 0) {
        $amount = min($amount, $max_discount);
      }

      return round(min($eligible_amount, $amount), 2);
    }

    if ($discount_type === 'fixed') {
      return round(min($eligible_amount, $discount_value), 2);
    }

    return 0.0;
  }

  /**
   * Deduct voucher discount proportionally from eligible items' remaining subtotals.
   */
  private static function deduct_remaining_proportionally(
    array &$remaining_by_item,
    array $eligible_items,
    float $discount_amount
  ): void {
    if ($discount_amount <= 0 || empty($eligible_items)) {
      return;
    }

    $eligible_remaining = 0.0;
    foreach ($eligible_items as $eligible_item) {
      $eligible_remaining += $remaining_by_item[$eligible_item['id_cart_item']] ?? 0.0;
    }

    if ($eligible_remaining <= 0) {
      return;
    }

    $non_zero_items = array_values(array_filter(
      $eligible_items,
      fn($eligible_item) => ($remaining_by_item[$eligible_item['id_cart_item']] ?? 0.0) > 0
    ));

    if (empty($non_zero_items)) {
      return;
    }

    $remaining_to_allocate = min($discount_amount, $eligible_remaining);
    $last_index            = count($non_zero_items) - 1;

    foreach ($non_zero_items as $index => $eligible_item) {
      $item_id   = $eligible_item['id_cart_item'];
      $item_left = $remaining_by_item[$item_id] ?? 0.0;

      if ($index === $last_index) {
        $share = min($item_left, $remaining_to_allocate);
      } else {
        $share = round($discount_amount * ($item_left / $eligible_remaining), 2);
        $share = min($item_left, $share, $remaining_to_allocate);
      }

      $remaining_by_item[$item_id] = round(max(0, $item_left - $share), 2);
      $remaining_to_allocate       = round(max(0, $remaining_to_allocate - $share), 2);
    }
  }
}
