<?php
namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Checkout;
use App\Models\Owner;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HistoryCheckoutController extends Controller
{
  private const CHECKOUT_STATUSES = ['new', 'processing', 'shipped', 'delivered', 'canceled'];

  /**
   * Display the authenticated user's storefront checkout history.
   */
  public function index(Request $request)
  {
    $user_id = Auth::id();
    $rows    = DB::table('checkouts')
      ->select('status', DB::raw('COUNT(*) as total'))
      ->whereNull('deleted_at')->where('user_id', $user_id)
      ->groupBy('status')->pluck('total', 'status');

    $status_counts = [
      'all'        => 0,
      'new'        => 0,
      'processing' => 0,
      'shipped'    => 0,
      'delivered'  => 0,
      'canceled'   => 0,
    ];

    foreach (self::CHECKOUT_STATUSES as $status) {
      $status_counts[$status]  = (int) ($rows[$status] ?? 0);
      $status_counts['all']   += $status_counts[$status];
    }

    $query = Checkout::select([
      'id_checkout', 'checkout_code', 'user_id',
      'source', 'shipping_method', 'shipping_cost',
      'payment_method', 'payment_status', 'subtotal',
      'product_discount_total', 'voucher_discount_total', 'total_price',
      'status', 'created_at', 'updated_at',
    ])->where('user_id', $user_id);

    // Status filter
    $selected_status = $request->input('status', 'all');
    if (! in_array($selected_status, self::CHECKOUT_STATUSES, true)) {
      $selected_status = 'all';
    }
    if ($selected_status !== 'all') {
      $query->where('status', $selected_status);
    }

    // Search
    if ($request->filled('search')) {
      $search_term = trim($request->search);

      $query->where(function ($sub_query) use ($search_term) {
        $sub_query->where('checkout_code', 'like', "%{$search_term}%")
          ->orWhereHas('items', function ($item_query) use ($search_term) {
            $item_query->where('product_name', 'like', "%{$search_term}%");
          });
      });
    }

    // sorting
    $sort_key = $request->input('sort', 'newest');
    if ($sort_key === 'oldest') {
      $query->orderBy('created_at', 'asc');
    } elseif ($sort_key === 'highest') {
      $query->orderBy('total_price', 'desc');
    } elseif ($sort_key === 'lowest') {
      $query->orderBy('total_price', 'asc');
    } else {
      $sort_key = 'newest';
      $query->orderBy('created_at', 'desc');
    }

    $per_page  = max(1, min(50, (int) ($request->per_page ?? 10)));
    $checkouts = $query->paginate($per_page)->withQueryString();

    $checkouts->getCollection()->load([
      'items' => function ($item_query) {
        $item_query->select([
          'id_checkout_item', 'checkout_id', 'store_id',
          'product_name', 'variant_name', 'color',
          'size', 'image_path', 'qty',
          'price_unit', 'discount_unit', 'final_price_unit',
          'subtotal',
        ]);
      },
    ]);

    $checkouts->getCollection()->transform(function (Checkout $checkout) {
      $all_items = $checkout->items;
      $checkout->setAttribute('items_count', $all_items->count());
      $checkout->setRelation('items', $all_items->take(3)->values());

      return $checkout;
    });

    return Inertia('Checkouts/history', [
      'checkouts'     => $checkouts,
      'status_counts' => $status_counts,
      'filters'       => [
        'search'   => $request->input('search', ''),
        'status'   => $selected_status,
        'sort'     => $sort_key,
        'per_page' => $per_page,
      ],
    ]);
  }

  /**
   * Display the detail view for a single checkout owned by the current user.
   */
  public function show(Checkout $checkout)
  {
    abort_unless($checkout->user_id === Auth::id(), 403, 'Anda tidak memiliki akses ke checkout ini.');

    $checkout->load([
      'items.store:id_store,name',
      'checkout_vouchers',
    ]);

    return Inertia('Checkouts/history-show', [
      'checkout' => $checkout,
    ]);
  }

  /**
   * Confirm delivery for a shipped checkout owned by the current user.
   */
  public function confirm_delivery(Request $request, Checkout $checkout)
  {
    abort_unless($checkout->user_id === Auth::id(), 403, 'Anda tidak memiliki akses ke checkout ini.');

    $result = DB::transaction(function () use ($checkout) {
      $locked_checkout = Checkout::with('items')
        ->where('id_checkout', $checkout->id_checkout)
        ->lockForUpdate()->firstOrFail();

      if ($locked_checkout->status !== 'shipped') {
        return [
          'ok'      => false,
          'message' => 'Hanya checkout berstatus Shipped yang dapat dikonfirmasi telah diterima.',
        ];
      }

      $locked_checkout->update([
        'status'     => 'delivered',
        'updated_by' => Auth::id(),
      ]);

      return [
        'ok'        => true,
        'code'      => $locked_checkout->checkout_code,
        'store_ids' => $locked_checkout->items->pluck('store_id')->filter()->all(),
      ];
    });

    if (! $result['ok']) {
      if ($request->input('redirect_to') === 'show') {
        return redirect()
          ->route('checkout.history.show', ['checkout' => $checkout->id_checkout])
          ->with('error', $result['message']);
      }

      return redirect()
        ->route('checkout.history.index')
        ->with('error', $result['message']);
    }

    Cache::forget('dashboard.checkouts.status_counts.admin');
    $unique_store_ids = array_values(array_unique(array_filter($result['store_ids'])));
    if (! empty($unique_store_ids)) {
      $owner_user_ids = Owner::whereIn('store_id', $unique_store_ids)
        ->pluck('user_id')->unique()->all();

      foreach ($owner_user_ids as $owner_user_id) {
        Cache::forget('dashboard.checkouts.status_counts.owner.' . $owner_user_id);
      }
    }

    if ($request->input('redirect_to') === 'show') {
      return redirect()
        ->route('checkout.history.show', ['checkout' => $checkout->id_checkout])
        ->with('success', "Checkout {$result['code']} berhasil dikonfirmasi telah diterima.");
    }

    return redirect()
      ->route('checkout.history.index')
      ->with('success', "Checkout {$result['code']} berhasil dikonfirmasi telah diterima.");
  }

  /**
   * Cancel a newly placed checkout owned by the current user and restore variant stock.
   */
  public function cancel(Request $request, Checkout $checkout)
  {
    abort_unless($checkout->user_id === Auth::id(), 403, 'Anda tidak memiliki akses ke checkout ini.');

    $result = DB::transaction(function () use ($checkout) {
      $locked_checkout = Checkout::with('items')
        ->where('id_checkout', $checkout->id_checkout)
        ->lockForUpdate()->firstOrFail();

      if ($locked_checkout->status !== 'new') {
        return [
          'ok'      => false,
          'message' => 'Hanya checkout berstatus New yang dapat dibatalkan.',
        ];
      }

      foreach ($locked_checkout->items as $item) {
        if (! $item->product_variant_id) {
          continue;
        }

        $variant = ProductVariant::where('id_product_variant', $item->product_variant_id)
          ->lockForUpdate()->first();

        if ($variant) {
          $variant->stock      = $variant->stock + $item->qty;
          $variant->updated_by = Auth::id();
          $variant->save();
        }
      }

      $locked_checkout->update([
        'status'     => 'canceled',
        'updated_by' => Auth::id(),
      ]);

      return [
        'ok'        => true,
        'code'      => $locked_checkout->checkout_code,
        'store_ids' => $locked_checkout->items->pluck('store_id')->filter()->all(),
      ];
    });

    if (! $result['ok']) {
      if ($request->input('redirect_to') === 'show') {
        return redirect()
          ->route('checkout.history.show', ['checkout' => $checkout->id_checkout])
          ->with('error', $result['message']);
      }

      return redirect()
        ->route('checkout.history.index')
        ->with('error', $result['message']);
    }

    Cache::forget('dashboard.checkouts.status_counts.admin');
    $unique_store_ids = array_values(array_unique(array_filter($result['store_ids'])));
    if (! empty($unique_store_ids)) {
      $owner_user_ids = Owner::whereIn('store_id', $unique_store_ids)
        ->pluck('user_id')->unique()->all();

      foreach ($owner_user_ids as $owner_user_id) {
        Cache::forget('dashboard.checkouts.status_counts.owner.' . $owner_user_id);
      }
    }

    if ($request->input('redirect_to') === 'show') {
      return redirect()
        ->route('checkout.history.show', ['checkout' => $checkout->id_checkout])
        ->with('success', "Checkout {$result['code']} berhasil dibatalkan dan stok telah dikembalikan.");
    }

    return redirect()
      ->route('checkout.history.index')
      ->with('success', "Checkout {$result['code']} berhasil dibatalkan dan stok telah dikembalikan.");
  }

  /**
   * Re-add available items from a previous checkout into the user's cart.
   */
  public function buy_again(Request $request, Checkout $checkout)
  {
    abort_unless($checkout->user_id === Auth::id(), 403, 'Anda tidak memiliki akses ke checkout ini.');

    $checkout->load('items');
    $user_id = Auth::id();

    $summary = DB::transaction(function () use ($checkout, $user_id) {
      $cart = Cart::withTrashed()->where('user_id', $user_id)->first();

      if ($cart) {
        if ($cart->trashed()) {
          $cart->restore();
          $cart->update([
            'deleted_by' => null,
            'updated_by' => $user_id,
          ]);
        }
      } else {
        $cart = Cart::create([
          'id_cart'    => Str::uuid7()->toString(),
          'user_id'    => $user_id,
          'created_by' => $user_id,
          'updated_by' => $user_id,
        ]);
      }

      $added_count   = 0;
      $skipped_count = 0;

      foreach ($checkout->items as $item) {
        if (! $item->product_variant_id) {
          $skipped_count++;
          continue;
        }

        $variant = ProductVariant::with('product:id_product,is_active')
          ->where('id_product_variant', $item->product_variant_id)
          ->first();

        if (
          ! $variant
          || ! $variant->is_variant_active
          || ! $variant->product
          || ! $variant->product->is_active
          || $variant->stock <= 0
        ) {
          $skipped_count++;
          continue;
        }

        $desired_qty = max(1, (int) $item->qty);
        $cart_item   = CartItem::withTrashed()
          ->where('cart_id', $cart->id_cart)
          ->where('product_variant_id', $variant->id_product_variant)
          ->first();

        if ($cart_item) {
          $was_trashed = $cart_item->trashed();
          if ($was_trashed) {
            $cart_item->restore();
          }

          $next_qty = $was_trashed
            ? min($variant->stock, $desired_qty)
            : min($variant->stock, $cart_item->qty + $desired_qty);

          $cart_item->update([
            'qty'         => $next_qty,
            'price_unit'  => $variant->price,
            'is_selected' => true,
            'deleted_by'  => null,
            'updated_by'  => $user_id,
          ]);
        } else {
          CartItem::create([
            'id_cart_item'       => Str::uuid7()->toString(),
            'cart_id'            => $cart->id_cart,
            'product_variant_id' => $variant->id_product_variant,
            'is_selected'        => true,
            'qty'                => min($variant->stock, $desired_qty),
            'price_unit'         => $variant->price,
            'created_by'         => $user_id,
            'updated_by'         => $user_id,
          ]);
        }

        $added_count++;
      }

      return [
        'added_count'   => $added_count,
        'skipped_count' => $skipped_count,
      ];
    });

    if ($summary['added_count'] === 0) {
      if ($request->input('redirect_to') === 'show') {
        return redirect()
          ->route('checkout.history.show', ['checkout' => $checkout->id_checkout])
          ->with('error', 'Semua item dari checkout ini sudah tidak tersedia atau stok habis.');
      }

      return redirect()
        ->route('checkout.history.index')
        ->with('error', 'Semua item dari checkout ini sudah tidak tersedia atau stok habis.');
    }

    if ($summary['skipped_count'] > 0) {
      return redirect()
        ->route('cart')
        ->with(
          'success',
          "{$summary['added_count']} item(s) added to cart ({$summary['skipped_count']} skipped because unavailable or out of stock)."
        );
    }

    return redirect()
      ->route('cart')
      ->with(
        'success',
        "{$summary['added_count']} item(s) added back to cart."
      );
  }
}
