<?php
namespace App\Http\Controllers;

use App\Helpers\DiscountHelper;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CartVoucher;
use App\Models\Checkout;
use App\Models\CheckoutItem;
use App\Models\CheckoutVoucher;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
  /**
   * Display checkout page with selected cart items, discounts, and user addresses.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', Checkout::class);

    /** @var User|null $user */
    $user   = $request->user();
    $source = $request->query('source') === 'buy_now' ? 'buy_now' : 'cart';

    $addresses = [];
    if ($user) {
      $addresses = UserAddress::select([
        'id_user_address',
        'address',
        'zip_code',
        'province_id',
        'subdistrict_id',
        'city_id',
        'label',
        'is_primary',
      ])->where('user_id', $user->id_user)->orderByDesc('is_primary')
        ->orderBy('created_at', 'asc')->get()->toArray();
    }

    $checkout_items   = [];
    $applied_vouchers = [];
    $checkout_summary = [
      'selected_count'                  => 0,
      'subtotal_before_discount'        => 0,
      'product_discount_total'          => 0,
      'subtotal_after_product_discount' => 0,
      'voucher_discount_total'          => 0,
      'total_discount'                  => 0,
      'grand_total'                     => 0,
    ];

    if ($user) {
      $cart = Cart::with([
        'items'                        => function ($query) {
          $query->select(['id_cart_item', 'cart_id', 'product_variant_id', 'is_selected', 'qty', 'price_unit'])
            ->where('is_selected', true);
        },
        'items.product_variant:id_product_variant,product_id,name,slug,price,stock,color,size',
        'items.product_variant.images' => function ($query) {
          $query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
            ->orderByDesc('is_primary')->limit(1);
        },
        'items.product_variant.product:id_product,name,slug,store_id,category_id',
        'items.product_variant.product.category:id_category,name',
        'items.product_variant.product.store:id_store,name',
        'items.product_variant.discount_product_variants:id_discount_product_variant,product_discount_id,product_variant_id',
        'items.product_variant.discount_product_variants.product_discount:id_product_discount,store_id,name,discount_type,discount_value,is_active,start_date,end_date,deleted_at',
        'cart_vouchers:id_cart_voucher,cart_id,voucher_id',
        'cart_vouchers.voucher.voucher_categories:id_voucher_category,voucher_id,category_id',
        'cart_vouchers.voucher.voucher_categories.category:id_category,name',
        'cart_vouchers.voucher.store:id_store,name',
      ])->where('user_id', $user->id_user)->first();

      if ($cart) {
        $calculated       = DiscountHelper::calculate_cart_summary($cart);
        $checkout_items   = array_values(array_filter($calculated['items'], fn($item) => $item['is_selected']));
        $applied_vouchers = $calculated['applied_vouchers'];
        $checkout_summary = $calculated['summary'];
      }
    }

    $recipient = [
      'name'         => $user?->name ?? '',
      'number_phone' => $user?->number_phone ?? '',
      'email'        => $user?->email ?? '',
    ];

    $shipping_methods = [
      [
        'id'          => 'regular',
        'name'        => 'Regular',
        'description' => 'Estimated delivery: 5-7 business days',
        'price'       => 0,
      ],
      [
        'id'          => 'express',
        'name'        => 'Express',
        'description' => 'Estimated delivery: 2-3 business days',
        'price'       => 15,
      ],
      [
        'id'          => 'same_day',
        'name'        => 'Same Day',
        'description' => 'Estimated delivery: Today by 8:00 PM',
        'price'       => 30,
      ],
    ];

    $payment_methods = [
      [
        'id'          => 'bank_transfer',
        'name'        => 'Bank Transfer',
        'description' => 'Virtual Account',
      ],
      [
        'id'          => 'ewallet',
        'name'        => 'E-Wallet / QRIS',
        'description' => 'Instant Verification',
      ],
      [
        'id'          => 'card',
        'name'        => 'Credit / Debit Card',
        'description' => 'Visa, Mastercard, Amex',
      ],
    ];

    return Inertia('checkout', compact(
      'checkout_items',
      'applied_vouchers',
      'checkout_summary',
      'addresses',
      'recipient',
      'shipping_methods',
      'payment_methods',
      'source'
    ));
  }

  /**
   * Prepare a direct Buy Now item inside cart_items and redirect to checkout.
   */
  public function buy_now(Request $request)
  {
    Gate::authorize('store', Checkout::class);

    $validator = Validator::make($request->all(), [
      'product_variant_id' => 'required|string|exists:product_variants,id_product_variant',
      'qty'                => 'required|integer|min:1',
    ]);

    if ($validator->fails()) {
      if ($request->filled('product_slug')) {
        return redirect()
          ->route('products.show', ['product' => $request->input('product_slug')])
          ->withErrors($validator)
          ->with('error', $validator->errors()->first());
      }

      return redirect()
        ->route('products.index')
        ->withErrors($validator)
        ->with('error', $validator->errors()->first());
    }

    /** @var User $user */
    $user               = $request->user();
    $product_variant_id = $request->input('product_variant_id');
    $qty                = $request->input('qty');

    DB::transaction(function () use ($user, $product_variant_id, $qty) {
      $variant = ProductVariant::with('product:id_product,is_active')
        ->where('id_product_variant', $product_variant_id)
        ->lockForUpdate()->first();

      if (! $variant || ! $variant->is_variant_active || ! $variant->product || ! $variant->product->is_active) {
        throw ValidationException::withMessages([
          'product_variant_id' => 'Produk atau varian sedang tidak tersedia.',
        ]);
      }

      if ($variant->stock < $qty) {
        throw ValidationException::withMessages([
          'qty' => "Stok tidak mencukupi. Tersisa {$variant->stock} unit.",
        ]);
      }

      $cart = Cart::withTrashed()->where('user_id', $user->id_user)->first();

      if ($cart) {
        if ($cart->trashed()) {
          $cart->restore();
          $cart->deleted_by = null;
          $cart->updated_by = $user->id_user;
          $cart->save();
        }
      } else {
        $cart = Cart::create([
          'id_cart'    => Str::orderedUuid()->toString(),
          'user_id'    => $user->id_user,
          'created_by' => $user->id_user,
          'updated_by' => $user->id_user,
        ]);
      }

      CartItem::where('cart_id', $cart->id_cart)
        ->where('product_variant_id', '!=', $variant->id_product_variant)
        ->update([
          'is_selected' => false,
          'updated_by'  => $user->id_user,
        ]);

      $cart_item = CartItem::withTrashed()->where('cart_id', $cart->id_cart)
        ->where('product_variant_id', $variant->id_product_variant)
        ->first();

      if ($cart_item) {
        if ($cart_item->trashed()) {
          $cart_item->restore();
          $cart_item->deleted_by = null;
        }
        $cart_item->qty         = $qty;
        $cart_item->price_unit  = $variant->price;
        $cart_item->is_selected = true;
        $cart_item->updated_by  = $user->id_user;
        $cart_item->save();
      } else {
        CartItem::create([
          'id_cart_item'       => Str::orderedUuid()->toString(),
          'cart_id'            => $cart->id_cart,
          'product_variant_id' => $variant->id_product_variant,
          'is_selected'        => true,
          'qty'                => $qty,
          'price_unit'         => $variant->price,
          'created_by'         => $user->id_user,
          'updated_by'         => $user->id_user,
        ]);
      }
    });

    return redirect()->route('checkout.index', ['source' => 'buy_now']);
  }

  /**
   * Store a newly created checkout transaction from selected cart items.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Checkout::class);

    $validator = Validator::make($request->all(), [
      'user_address_id' => 'required|string|exists:user_addresses,id_user_address',
      'shipping_method' => 'required|string|in:regular,express,same_day',
      'payment_method'  => 'required|string|in:bank_transfer,ewallet,card',
      'source'          => 'nullable|string|in:cart,buy_now',
      'notes'           => 'nullable|string|max:500',
    ]);

    if ($validator->fails()) {
      $route_params = $request->input('source') === 'buy_now'
        ? ['source' => 'buy_now']
        : [];

      return redirect()
        ->route('checkout.index', $route_params)
        ->withErrors($validator)
        ->withInput();
    }

    /** @var User $user */
    $user            = $request->user();
    $user_address_id = $request->input('user_address_id');
    $shipping_method = $request->input('shipping_method');
    $payment_method  = $request->input('payment_method');
    $source          = $request->input('source', 'cart');
    $notes           = $request->input('notes');

    $shipping_costs = [
      'regular'  => 0,
      'express'  => 15,
      'same_day' => 30,
    ];

    $checkout = DB::transaction(function () use (
      $user,
      $user_address_id,
      $shipping_method,
      $payment_method,
      $source,
      $notes,
      $shipping_costs
    ) {
      $address = UserAddress::where('id_user_address', $user_address_id)
        ->where('user_id', $user->id_user)->first();

      if (! $address) {
        throw ValidationException::withMessages([
          'user_address_id' => 'Alamat pengiriman tidak ditemukan untuk akun Anda.',
        ]);
      }

      $cart = Cart::with([
        'items'                        => function ($query) {
          $query->select(['id_cart_item', 'cart_id', 'product_variant_id', 'is_selected', 'qty', 'price_unit'])
            ->where('is_selected', true);
        },
        'items.product_variant:id_product_variant,product_id,name,slug,sku,price,stock,color,size,is_variant_active',
        'items.product_variant.images' => function ($query) {
          $query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
            ->orderByDesc('is_primary')
            ->limit(1);
        },
        'items.product_variant.product:id_product,name,slug,store_id,category_id,is_active',
        'items.product_variant.product.category:id_category,name',
        'items.product_variant.product.store:id_store,name',
        'items.product_variant.discount_product_variants:id_discount_product_variant,product_discount_id,product_variant_id',
        'items.product_variant.discount_product_variants.product_discount:id_product_discount,store_id,name,discount_type,discount_value,is_active,start_date,end_date,deleted_at',
        'cart_vouchers:id_cart_voucher,cart_id,voucher_id',
        'cart_vouchers.voucher.voucher_categories:id_voucher_category,voucher_id,category_id',
        'cart_vouchers.voucher.voucher_categories.category:id_category,name',
        'cart_vouchers.voucher.store:id_store,name',
      ])->where('user_id', $user->id_user)->first();

      if (! $cart || $cart->items->isEmpty()) {
        throw ValidationException::withMessages([
          'items' => 'Tidak ada produk yang dipilih untuk checkout.',
        ]);
      }

      $variant_ids     = $cart->items->pluck('product_variant_id')->unique()->values()->all();
      $locked_variants = ProductVariant::with('product:id_product,name,store_id,is_active')
        ->whereIn('id_product_variant', $variant_ids)->lockForUpdate()
        ->get()->keyBy('id_product_variant');

      foreach ($cart->items as $cart_item) {
        $locked_variant = $locked_variants->get($cart_item->product_variant_id);

        if (! $locked_variant || ! $locked_variant->is_variant_active || ! $locked_variant->product || ! $locked_variant->product->is_active) {
          throw ValidationException::withMessages([
            'items' => 'Salah satu produk atau varian sudah tidak aktif.',
          ]);
        }

        if ($locked_variant->stock < $cart_item->qty) {
          $item_name = $locked_variant->product->name . ' - ' . $locked_variant->name;
          throw ValidationException::withMessages([
            'items' => "Stok {$item_name} tidak mencukupi. Tersisa {$locked_variant->stock} unit.",
          ]);
        }
      }

      $calculated     = DiscountHelper::calculate_cart_summary($cart);
      $selected_items = array_values(array_filter($calculated['items'], fn($item) => $item['is_selected']));
      $valid_vouchers = array_values(array_filter($calculated['applied_vouchers'], fn($voucher) => $voucher['is_valid']));
      $summary        = $calculated['summary'];

      if (empty($selected_items)) {
        throw ValidationException::withMessages([
          'items' => 'Tidak ada produk yang dipilih untuk checkout.',
        ]);
      }

      $locked_vouchers = collect();
      if (! empty($valid_vouchers)) {
        $voucher_ids     = array_column($valid_vouchers, 'id_voucher');
        $locked_vouchers = Voucher::whereIn('id_voucher', $voucher_ids)
          ->lockForUpdate()->get()->keyBy('id_voucher');

        foreach ($valid_vouchers as $voucher_entry) {
          $locked_voucher = $locked_vouchers->get($voucher_entry['id_voucher']);

          if (! $locked_voucher || ! $locked_voucher->is_active) {
            throw ValidationException::withMessages([
              'voucher' => "Voucher {$voucher_entry['code']} sudah tidak aktif.",
            ]);
          }

          if ($locked_voucher->max_apply !== null && $locked_voucher->used_count >= $locked_voucher->max_apply) {
            throw ValidationException::withMessages([
              'voucher' => "Kuota voucher {$locked_voucher->code} sudah habis.",
            ]);
          }

          if ($locked_voucher->max_apply_per_user !== null) {
            $user_usage_count = CheckoutVoucher::where('voucher_id', $locked_voucher->id_voucher)
              ->whereHas('checkout', function ($query) use ($user) {
                $query->where('user_id', $user->id_user)
                  ->where('status', '!=', 'canceled');
              })->count();

            if ($user_usage_count >= $locked_voucher->max_apply_per_user) {
              throw ValidationException::withMessages([
                'voucher' => "Batas pemakaian voucher {$locked_voucher->code} untuk akun Anda sudah habis.",
              ]);
            }
          }
        }
      }

      $checkout_code = sprintf('ORD-%s-%s', date('Y'), strtoupper(Str::random(6)));
      while (Checkout::withTrashed()->where('checkout_code', $checkout_code)->exists()) {
        $checkout_code = sprintf('ORD-%s-%s', date('Y'), strtoupper(Str::random(6)));
      }

      $shipping_cost = $shipping_costs[$shipping_method];
      $total_price   = round($summary['grand_total'] + $shipping_cost, 2);

      $checkout = Checkout::create([
        'id_checkout'            => Str::orderedUuid()->toString(),
        'checkout_code'          => $checkout_code,
        'user_id'                => $user->id_user,
        'user_address_id'        => $address->id_user_address,
        'cart_id'                => $cart->id_cart,
        'source'                 => $source,
        'recipient_name'         => $user->name,
        'recipient_phone'        => $user->number_phone,
        'recipient_email'        => $user->email,
        'shipping_address'       => $address->address,
        'shipping_zip_code'      => $address->zip_code,
        'shipping_label'         => $address->label,
        'shipping_method'        => $shipping_method,
        'shipping_cost'          => $shipping_cost,
        'payment_method'         => $payment_method,
        'payment_status'         => 'unpaid',
        'subtotal'               => $summary['subtotal_before_discount'],
        'product_discount_total' => $summary['product_discount_total'],
        'voucher_discount_total' => $summary['voucher_discount_total'],
        'total_price'            => $total_price,
        'status'                 => 'new',
        'notes'                  => $notes,
        'created_by'             => $user->id_user,
        'updated_by'             => $user->id_user,
      ]);

      // save checkoutitem
      foreach ($selected_items as $item) {
        $locked_variant = $locked_variants->get($item['product_variant_id']);

        CheckoutItem::create([
          'id_checkout_item'   => Str::orderedUuid()->toString(),
          'checkout_id'        => $checkout->id_checkout,
          'product_variant_id' => $item['product_variant_id'],
          'product_id'         => $locked_variant?->product_id,
          'store_id'           => $item['store_id'] ?? $locked_variant?->product?->store_id,
          'product_name'       => $item['name'],
          'variant_name'       => $item['variant_name'],
          'color'              => $item['color'],
          'size'               => $item['size'],
          'sku'                => $locked_variant?->sku,
          'image_path'         => $item['image'],
          'qty'                => $item['qty'],
          'price_unit'         => $item['base_price_unit'],
          'discount_unit'      => $item['product_discount_unit'],
          'final_price_unit'   => $item['final_price_unit'],
          'subtotal'           => $item['line_subtotal'],
          'created_by'         => $user->id_user,
          'updated_by'         => $user->id_user,
        ]);

        $locked_variant->stock      = $locked_variant->stock - $item['qty'];
        $locked_variant->updated_by = $user->id_user;
        $locked_variant->save();
      }

      // check for voucher
      foreach ($valid_vouchers as $voucher_entry) {
        $locked_voucher = $locked_vouchers->get($voucher_entry['id_voucher']);

        CheckoutVoucher::create([
          'id_checkout_voucher' => Str::orderedUuid()->toString(),
          'checkout_id'         => $checkout->id_checkout,
          'voucher_id'          => $voucher_entry['id_voucher'],
          'code'                => $voucher_entry['code'],
          'discount_amount'     => $voucher_entry['discount_amount'],
          'created_by'          => $user->id_user,
          'updated_by'          => $user->id_user,
        ]);

        $locked_voucher->used_count = $locked_voucher->used_count + 1;
        $locked_voucher->updated_by = $user->id_user;
        $locked_voucher->save();
      }

      // soft delete cart and voucher after checkout
      $checked_out_item_ids = $cart->items->pluck('id_cart_item')->all();
      CartItem::whereIn('id_cart_item', $checked_out_item_ids)
        ->update(['deleted_by' => $user->id_user]);
      CartItem::whereIn('id_cart_item', $checked_out_item_ids)->delete();

      $used_cart_voucher_ids = array_values(array_filter(array_column($valid_vouchers, 'id_cart_voucher')));
      if (! empty($used_cart_voucher_ids)) {
        CartVoucher::whereIn('id_cart_voucher', $used_cart_voucher_ids)
          ->update(['deleted_by' => $user->id_user]);
        CartVoucher::whereIn('id_cart_voucher', $used_cart_voucher_ids)->delete();
      }

      return $checkout;
    });

    return redirect()
      ->route('checkout.history.index')
      ->with('checkout_success', "Checkout {$checkout->checkout_code} created successfully!");
  }

  /**
   * Display the specified checkout details as JSON.
   */
  public function show(Checkout $checkout)
  {
    Gate::authorize('show', $checkout);

    $checkout->load(['items', 'checkout_vouchers', 'user_address']);

    return response()->json([
      'data' => $checkout,
    ]);
  }

  /**
   * Update checkout status and payment status, restoring stock on cancellation.
   */
  public function update(Request $request, Checkout $checkout)
  {
    Gate::authorize('update', $checkout);

    $validator = Validator::make($request->all(), [
      'status'         => 'nullable|string|in:new,processing,shipped,delivered,canceled',
      'payment_status' => 'nullable|string|in:unpaid,paid,refunded',
    ]);

    if ($validator->fails()) {
      return response()->json([
        'message' => $validator->errors()->first(),
        'errors'  => $validator->errors()->toArray(),
      ], 422);
    }

    /** @var User $user */
    $user = $request->user();

    $updated_checkout = DB::transaction(function () use ($request, $checkout, $user) {
      $locked_checkout = Checkout::with('items')->where('id_checkout', $checkout->id_checkout)
        ->lockForUpdate()->firstOrFail();

      $previous_status = $locked_checkout->status;
      $next_status     = $request->input('status', $previous_status);

      // restock if transaction failed
      if ($next_status === 'canceled' && $previous_status !== 'canceled') {
        foreach ($locked_checkout->items as $item) {
          if (! $item->product_variant_id) {
            continue;
          }

          $variant = ProductVariant::where('id_product_variant', $item->product_variant_id)
            ->lockForUpdate()->first();

          if ($variant) {
            $variant->stock      = $variant->stock + $item->qty;
            $variant->updated_by = $user->id_user;
            $variant->save();
          }
        }
      }

      if ($request->has('status')) {
        $locked_checkout->status = $next_status;
      }

      if ($request->has('payment_status')) {
        $locked_checkout->payment_status = $request->input('payment_status');
      }

      $locked_checkout->updated_by = $user->id_user;
      $locked_checkout->save();

      return $locked_checkout->fresh(['items', 'checkout_vouchers']);
    });

    return response()->json([
      'message' => 'Checkout berhasil diperbarui.',
      'data'    => $updated_checkout,
    ]);
  }

  /**
   * Cancel checkout, restore variant stock if needed, and soft delete the record.
   */
  public function destroy(Checkout $checkout)
  {
    Gate::authorize('delete', $checkout);

    /** @var User $user */
    $user = request()->user();

    DB::transaction(function () use ($checkout, $user) {
      $locked_checkout = Checkout::with('items')->where('id_checkout', $checkout->id_checkout)
        ->lockForUpdate()->firstOrFail();

      if ($locked_checkout->status !== 'canceled') {
        foreach ($locked_checkout->items as $item) {
          if (! $item->product_variant_id) {
            continue;
          }

          $variant = ProductVariant::where('id_product_variant', $item->product_variant_id)
            ->lockForUpdate()->first();

          if ($variant) {
            $variant->stock      = $variant->stock + $item->qty;
            $variant->updated_by = $user->id_user;
            $variant->save();
          }
        }

        $locked_checkout->status = 'canceled';
      }

      $locked_checkout->updated_by = $user->id_user;
      $locked_checkout->deleted_by = $user->id_user;
      $locked_checkout->save();
      $locked_checkout->delete();
    });

    return response()->json([
      'message' => 'Checkout berhasil dibatalkan dan dihapus.',
    ]);
  }
}
