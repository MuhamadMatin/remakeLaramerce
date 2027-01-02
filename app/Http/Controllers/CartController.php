<?php
namespace App\Http\Controllers;

use App\Helpers\DiscountHelper;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CartVoucher;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{

  /**
   * Display shopping cart page with real-time product discounts and available vouchers.
   */
  public function index(Request $request)
  {
    $user               = $request->user();
    $cart_items         = [];
    $applied_vouchers   = [];
    $available_vouchers = DiscountHelper::get_available_vouchers();
    $cart_summary       = [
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
        'items:id_cart_item,cart_id,product_variant_id,is_selected,qty,price_unit',
        'items.product_variant:id_product_variant,product_id,name,slug,price,stock',
        'items.product_variant.images' => function ($query) {
          $query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
            ->orderByDesc('is_primary')
            ->limit(1);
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
        $cart_items       = $calculated['items'];
        $applied_vouchers = $calculated['applied_vouchers'];
        $cart_summary     = $calculated['summary'];
      }
    }

    return Inertia('cart', compact('cart_items', 'applied_vouchers', 'cart_summary', 'available_vouchers'));
  }

  /**
   * Calculate product discounts and apply voucher codes for guest carts without DB writes.
   */
  public function apply(Request $request)
  {
    $validator = Validator::make($request->all(), [
      'items'                      => 'nullable|array',
      'items.*.product_variant_id' => 'required|string|exists:product_variants,id_product_variant',
      'items.*.qty'                => 'required|integer|min:1',
      'items.*.is_selected'        => 'nullable|boolean',
      'voucher_codes'              => 'nullable|array',
      'voucher_codes.*'            => 'string|max:50',
      'candidate_code'             => 'nullable|string|max:50',
    ]);

    if ($validator->fails()) {
      return response()->json([
        'message' => $validator->errors()->first(),
        'errors'  => $validator->errors()->toArray(),
      ], 422);
    }

    $guest_items   = $request->input('items', []);
    $voucher_codes = array_values(array_unique(array_filter(array_map(
      fn($code) => strtoupper(trim($code ?? '')),
      $request->input('voucher_codes', [])
    ))));

    $candidate_code = $request->input('candidate_code');

    if ($candidate_code !== null && trim($candidate_code) !== '') {
      $validation = DiscountHelper::validate_voucher_for_guest($guest_items, $voucher_codes, $candidate_code);

      if (! $validation['valid']) {
        return response()->json([
          'message' => $validation['message'],
          'errors'  => ['code' => $validation['message']],
        ], 422);
      }

      $voucher_codes[] = strtoupper($validation['voucher']->code);
      $voucher_codes   = array_values(array_unique($voucher_codes));
    }

    $calculated = DiscountHelper::calculate_guest_cart_summary($guest_items, $voucher_codes);

    return response()->json([
      'items'            => $calculated['items'],
      'applied_vouchers' => $calculated['applied_vouchers'],
      'summary'          => $calculated['summary'],
      'applied_codes'    => array_values(array_map(
        fn($voucher) => $voucher['code'],
        $calculated['applied_vouchers']
      )),
    ]);
  }

  /**
   * Add item to cart for authenticated user.
   */
  public function create(Request $request)
  {
    $validator = Validator::make($request->all(), [
      'product_variant_id' => 'required|string|exists:product_variants,id_product_variant',
      'qty'                => 'nullable|integer|min:1',
    ]);

    if ($validator->fails()) {
      $target_route = $request->input('redirect_to', 'cart');

      if ($target_route === 'index') {
        return redirect()
          ->route('index')
          ->withErrors($validator);
      }

      if ($target_route === 'products.index') {
        return redirect()
          ->route('products.index', is_array($request->input('redirect_query')) ? $request->input('redirect_query') : [])
          ->withErrors($validator);
      }

      if ($target_route === 'products.show' && $request->filled('product_slug')) {
        return redirect()
          ->route('products.show', ['product' => $request->input('product_slug')])
          ->withErrors($validator);
      }

      return redirect()
        ->route('cart')
        ->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()
        ->route('login');
    }

    $product_variant = ProductVariant::findOrFail($request->product_variant_id);
    $qty             = $request->input('qty', 1);
    $price_unit      = $product_variant->price;

    $cart = Cart::where('user_id', $user->id_user)->first();
    if (! $cart) {
      $cart = Cart::create([
        'id_cart'    => strtotime(now()) . uniqid(),
        'user_id'    => $user->id_user,
        'created_by' => $user->id_user,
      ]);
    }

    $cart_item = CartItem::where('cart_id', $cart->id_cart)
      ->where('product_variant_id', $product_variant->id_product_variant)
      ->first();

    if ($cart_item) {
      $cart_item->qty        += $qty;
      $cart_item->price_unit  = $price_unit;
      $cart_item->updated_by  = $user->id_user;
      $cart_item->save();
    } else {
      CartItem::create([
        'id_cart_item'       => strtotime(now()) . uniqid(),
        'cart_id'            => $cart->id_cart,
        'product_variant_id' => $product_variant->id_product_variant,
        'is_selected'        => true,
        'qty'                => $qty,
        'price_unit'         => $price_unit,
        'created_by'         => $user->id_user,
      ]);
    }

    $target_route = $request->input('redirect_to', 'cart');

    if ($target_route === 'index') {
      return redirect()
        ->route('index');
    }

    if ($target_route === 'products.index') {
      return redirect()
        ->route('products.index', is_array($request->input('redirect_query')) ? $request->input('redirect_query') : []);
    }

    if ($target_route === 'products.show' && $request->filled('product_slug')) {
      return redirect()
        ->route('products.show', ['product' => $request->input('product_slug')]);
    }

    return redirect()
      ->route('cart');
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
    //
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(Cart $cart)
  {
    //
  }

  /**
   * Update cart item qty or selection.
   */
  public function update(Request $request)
  {
    $validator = Validator::make($request->all(), [
      'id_cart_item' => 'required|string|exists:cart_items,id_cart_item',
      'qty'          => 'nullable|integer|min:1',
      'is_selected'  => 'nullable|boolean',
    ]);

    if ($validator->fails()) {
      return redirect()
        ->route('cart')
        ->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()
        ->route('login');
    }

    $cart_id   = Cart::where('user_id', $user->id_user)->value('id_cart');
    $cart_item = CartItem::where('id_cart_item', $request->id_cart_item)
      ->where('cart_id', $cart_id)
      ->firstOrFail();

    if ($request->has('qty')) {
      $cart_item->qty = $request->qty;
    }

    if ($request->has('is_selected')) {
      $cart_item->is_selected = $request->boolean('is_selected');
    }

    $cart_item->updated_by = $user->id_user;
    $cart_item->save();

    return redirect()
      ->route('cart');
  }

  /**
   * Remove single item from cart.
   */
  public function destroy(Request $request)
  {
    $validator = Validator::make($request->all(), [
      'id_cart_item' => 'required|string|exists:cart_items,id_cart_item',
    ]);

    if ($validator->fails()) {
      return redirect()
        ->route('cart')
        ->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()
        ->route('login');
    }

    $cart_id   = Cart::where('user_id', $user->id_user)->value('id_cart');
    $cart_item = CartItem::where('id_cart_item', $request->id_cart_item)
      ->where('cart_id', $cart_id)
      ->firstOrFail();

    $cart_item->deleted_by = $user->id_user;
    $cart_item->save();
    $cart_item->delete();

    return redirect()
      ->route('cart');
  }

  /**
   * Clear all items and applied vouchers in user's cart.
   */
  public function destroyAll(Request $request)
  {
    $user = $request->user();
    if (! $user) {
      return redirect()
        ->route('login');
    }

    $cart_id = Cart::where('user_id', $user->id_user)->value('id_cart');

    if ($cart_id) {
      // Soft-delete massal dalam 2 query tanpa loop N+1
      $now = now();

      CartItem::where('cart_id', $cart_id)->update([
        'deleted_by' => $user->id_user,
        'deleted_at' => $now,
      ]);

      CartVoucher::where('cart_id', $cart_id)->update([
        'deleted_by' => $user->id_user,
        'deleted_at' => $now,
      ]);
    }

    return redirect()
      ->route('cart');
  }

  /**
   * Sync guest localStorage items and simulated vouchers to user's database cart after login.
   */
  public function sync(Request $request)
  {
    $validator = Validator::make($request->all(), [
      'items'                      => 'nullable|array',
      'items.*.product_variant_id' => 'required|string|exists:product_variants,id_product_variant',
      'items.*.qty'                => 'required|integer|min:1',
      'items.*.is_selected'        => 'nullable|boolean',
      'voucher_codes'              => 'nullable|array',
      'voucher_codes.*'            => 'string|max:50',
    ]);

    if ($validator->fails()) {
      $target_route = $request->input('redirect_to', 'cart');

      if ($target_route === 'index') {
        return redirect()
          ->route('index')
          ->withErrors($validator);
      }

      if ($target_route === 'products.index') {
        return redirect()
          ->route('products.index', is_array($request->input('redirect_query')) ? $request->input('redirect_query') : [])
          ->withErrors($validator);
      }

      if ($target_route === 'products.show' && $request->filled('product_slug')) {
        return redirect()
          ->route('products.show', ['product' => $request->input('product_slug')])
          ->withErrors($validator);
      }

      if ($target_route === 'checkout.index') {
        return redirect()
          ->route('checkout.index', $request->filled('source') ? ['source' => $request->input('source')] : [])
          ->withErrors($validator);
      }

      if ($target_route === 'checkout.history.index') {
        return redirect()
          ->route('checkout.history.index')
          ->withErrors($validator);
      }

      if ($target_route === 'checkout.history.show' && $request->filled('checkout_id')) {
        return redirect()
          ->route('checkout.history.show', ['checkout' => $request->input('checkout_id')])
          ->withErrors($validator);
      }

      return redirect()
        ->route('cart')
        ->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()
        ->route('login');
    }

    $cart = Cart::where('user_id', $user->id_user)->first();
    if (! $cart) {
      $cart = Cart::create([
        'id_cart'    => strtotime(now()) . uniqid(),
        'user_id'    => $user->id_user,
        'created_by' => $user->id_user,
      ]);
    }
    $guest_items = $request->input('items', []);

    // Ambil seluruh varian & cart item eksisting dalam 2 query sebelum loop
    $requested_variant_ids = array_values(array_unique(array_filter(array_column($guest_items, 'product_variant_id'))));
    $variants_by_id        = ProductVariant::select(['id_product_variant', 'price'])
      ->whereIn('id_product_variant', $requested_variant_ids)
      ->get()
      ->keyBy('id_product_variant');

    $existing_items = CartItem::where('cart_id', $cart->id_cart)
      ->whereIn('product_variant_id', $requested_variant_ids)
      ->get()
      ->keyBy('product_variant_id');

    foreach ($guest_items as $item) {
      $product_variant = $variants_by_id->get($item['product_variant_id']);
      if (! $product_variant) {
        continue;
      }

      $qty         = $item['qty'];
      $price_unit  = $product_variant->price;
      $is_selected = isset($item['is_selected']) ? $item['is_selected'] : true;
      $cart_item   = $existing_items->get($product_variant->id_product_variant);

      if ($cart_item) {
        $cart_item->qty        += $qty;
        $cart_item->price_unit  = $price_unit;
        $cart_item->updated_by  = $user->id_user;
        $cart_item->save();
      } else {
        $created_item = CartItem::create([
          'id_cart_item'       => strtotime(now()) . uniqid(),
          'cart_id'            => $cart->id_cart,
          'product_variant_id' => $product_variant->id_product_variant,
          'is_selected'        => $is_selected,
          'qty'                => $qty,
          'price_unit'         => $price_unit,
          'created_by'         => $user->id_user,
        ]);
        $existing_items->put($product_variant->id_product_variant, $created_item);
      }
    }

    // Sinkronkan kode voucher simulasi guest yang masih valid
    $voucher_codes = $request->input('voucher_codes', []);
    if (! empty($voucher_codes)) {
      $cart->unsetRelation('items');

      foreach ($voucher_codes as $voucher_code) {
        $cart->unsetRelation('cart_vouchers');
        $validation = DiscountHelper::validate_voucher_for_cart($cart, $voucher_code);

        if ($validation['valid'] && $validation['voucher']) {
          $voucher_id     = $validation['voucher']->id_voucher;
          $existing_pivot = CartVoucher::withTrashed()
            ->where('cart_id', $cart->id_cart)
            ->where('voucher_id', $voucher_id)
            ->first();

          if ($existing_pivot && $existing_pivot->trashed()) {
            $existing_pivot->restore();
            $existing_pivot->deleted_by = null;
            $existing_pivot->updated_by = $user->id_user;
            $existing_pivot->save();
          } elseif (! $existing_pivot) {
            CartVoucher::create([
              'id_cart_voucher' => strtotime(now()) . uniqid(),
              'cart_id'         => $cart->id_cart,
              'voucher_id'      => $voucher_id,
              'created_by'      => $user->id_user,
            ]);
          }
        }
      }
    }

    $target_route = $request->input('redirect_to', 'cart');

    if ($target_route === 'index') {
      return redirect()
        ->route('index');
    }

    if ($target_route === 'products.index') {
      return redirect()
        ->route('products.index', is_array($request->input('redirect_query')) ? $request->input('redirect_query') : []);
    }

    if ($target_route === 'products.show' && $request->filled('product_slug')) {
      return redirect()
        ->route('products.show', ['product' => $request->input('product_slug')]);
    }

    if ($target_route === 'checkout.index') {
      return redirect()
        ->route('checkout.index', $request->filled('source') ? ['source' => $request->input('source')] : []);
    }

    if ($target_route === 'checkout.history.index') {
      return redirect()
        ->route('checkout.history.index');
    }

    if ($target_route === 'checkout.history.show' && $request->filled('checkout_id')) {
      return redirect()
        ->route('checkout.history.show', ['checkout' => $request->input('checkout_id')]);
    }

    return redirect()
      ->route('cart');
  }

  /**
   * Apply a promo voucher code to the authenticated user's cart.
   */
  public function addVoucher(Request $request)
  {
    $validator = Validator::make($request->all(), [
      'code' => 'required|string|max:50',
    ]);

    if ($validator->fails()) {
      if ($request->input('redirect_to') === 'checkout.index') {
        return redirect()
          ->route('checkout.index', $request->filled('source') ? ['source' => $request->input('source')] : [])
          ->withErrors($validator);
      }

      return redirect()
        ->route('cart')
        ->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()
        ->route('login');
    }

    $cart = Cart::where('user_id', $user->id_user)->first();
    if (! $cart) {
      $cart = Cart::create([
        'id_cart'    => strtotime(now()) . uniqid(),
        'user_id'    => $user->id_user,
        'created_by' => $user->id_user,
      ]);
    }
    $validation = DiscountHelper::validate_voucher_for_cart($cart, $request->input('code'));

    if (! $validation['valid']) {
      if ($request->input('redirect_to') === 'checkout.index') {
        return redirect()
          ->route('checkout.index', $request->filled('source') ? ['source' => $request->input('source')] : [])
          ->withErrors(['code' => $validation['message']]);
      }

      return redirect()
        ->route('cart')
        ->withErrors(['code' => $validation['message']]);
    }

    $voucher_id     = $validation['voucher']->id_voucher;
    $existing_pivot = CartVoucher::withTrashed()
      ->where('cart_id', $cart->id_cart)
      ->where('voucher_id', $voucher_id)
      ->first();

    if ($existing_pivot && $existing_pivot->trashed()) {
      $existing_pivot->restore();
      $existing_pivot->deleted_by = null;
      $existing_pivot->updated_by = $user->id_user;
      $existing_pivot->save();
    } elseif (! $existing_pivot) {
      CartVoucher::create([
        'id_cart_voucher' => strtotime(now()) . uniqid(),
        'cart_id'         => $cart->id_cart,
        'voucher_id'      => $voucher_id,
        'created_by'      => $user->id_user,
      ]);
    }

    if ($request->input('redirect_to') === 'checkout.index') {
      return redirect()
        ->route('checkout.index', $request->filled('source') ? ['source' => $request->input('source')] : []);
    }

    return redirect()
      ->route('cart');
  }

  /**
   * Remove an applied voucher from the authenticated user's cart.
   */
  public function destroyVoucher(Request $request)
  {
    $validator = Validator::make($request->all(), [
      'voucher_id' => 'required|string|exists:vouchers,id_voucher',
    ]);

    if ($validator->fails()) {
      if ($request->input('redirect_to') === 'checkout.index') {
        return redirect()
          ->route('checkout.index', $request->filled('source') ? ['source' => $request->input('source')] : [])
          ->withErrors($validator);
      }

      return redirect()
        ->route('cart')
        ->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()
        ->route('login');
    }

    $cart = Cart::where('user_id', $user->id_user)->first();
    if ($cart) {
      $cart_voucher = CartVoucher::where('cart_id', $cart->id_cart)
        ->where('voucher_id', $request->voucher_id)
        ->first();

      if ($cart_voucher) {
        $cart_voucher->deleted_by = $user->id_user;
        $cart_voucher->save();
        $cart_voucher->delete();
      }
    }

    if ($request->input('redirect_to') === 'checkout.index') {
      return redirect()
        ->route('checkout.index', $request->filled('source') ? ['source' => $request->input('source')] : []);
    }

    return redirect()
      ->route('cart');
  }
}
