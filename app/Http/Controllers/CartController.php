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
        'items.product_variant.images',
        'items.product_variant.product.category',
        'items.product_variant.product.store',
        'items.product_variant.discount_product_variants.product_discount',
        'cart_vouchers.voucher.voucher_categories.category',
        'cart_vouchers.voucher.store',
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
      fn($code) => strtoupper(trim((string) $code)),
      $request->input('voucher_codes', [])
    ))));

    $candidate_code = $request->input('candidate_code');

    if ($candidate_code !== null && trim((string) $candidate_code) !== '') {
      $validation = DiscountHelper::validate_voucher_for_guest($guest_items, $voucher_codes, (string) $candidate_code);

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
      return back()->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()->route('login');
    }

    $product_variant = ProductVariant::findOrFail($request->product_variant_id);
    $qty             = $request->input('qty', 1);
    $price_unit      = $product_variant->price;
    $cart            = $this->get_or_create_user_cart($user);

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

    return back()->with('success', 'Product added to cart!');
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
      return back()->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()->route('login');
    }

    $cart_item = CartItem::where('id_cart_item', $request->id_cart_item)
      ->whereHas('cart', function ($query) use ($user) {
        $query->where('user_id', $user->id_user);
      })
      ->firstOrFail();

    if ($request->has('qty')) {
      $cart_item->qty = $request->qty;
    }

    if ($request->has('is_selected')) {
      $cart_item->is_selected = $request->boolean('is_selected');
    }

    $cart_item->updated_by = $user->id_user;
    $cart_item->save();

    return back()->with('success', 'Cart updated!');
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
      return back()->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()->route('login');
    }

    $cart_item = CartItem::where('id_cart_item', $request->id_cart_item)
      ->whereHas('cart', function ($query) use ($user) {
        $query->where('user_id', $user->id_user);
      })
      ->firstOrFail();

    $cart_item->deleted_by = $user->id_user;
    $cart_item->save();
    $cart_item->delete();

    return back()->with('success', 'Item removed from cart!');
  }

  /**
   * Clear all items and applied vouchers in user's cart.
   */
  public function destroyAll(Request $request)
  {
    $user = $request->user();
    if (! $user) {
      return redirect()->route('login');
    }

    $cart = Cart::with(['items', 'cart_vouchers'])
      ->where('user_id', $user->id_user)
      ->first();

    if ($cart) {
      foreach ($cart->items as $cart_item) {
        $cart_item->deleted_by = $user->id_user;
        $cart_item->save();
        $cart_item->delete();
      }

      foreach ($cart->cart_vouchers as $cart_voucher) {
        $cart_voucher->deleted_by = $user->id_user;
        $cart_voucher->save();
        $cart_voucher->delete();
      }
    }

    return back()->with('success', 'Cart cleared!');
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
      return back()->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()->route('login');
    }

    $cart        = $this->get_or_create_user_cart($user);
    $guest_items = $request->input('items', []);

    foreach ($guest_items as $item) {
      $product_variant = ProductVariant::find($item['product_variant_id']);
      if (! $product_variant) {
        continue;
      }

      $qty         = $item['qty'];
      $price_unit  = $product_variant->price;
      $is_selected = isset($item['is_selected']) ? $item['is_selected'] : true;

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
          'is_selected'        => $is_selected,
          'qty'                => $qty,
          'price_unit'         => $price_unit,
          'created_by'         => $user->id_user,
        ]);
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
          $this->attach_voucher_to_cart($cart, $validation['voucher']->id_voucher, $user->id_user);
        }
      }
    }

    return back()->with('success', 'Cart synchronized successfully!');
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
      return back()->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()->route('login');
    }

    $cart       = $this->get_or_create_user_cart($user);
    $validation = DiscountHelper::validate_voucher_for_cart($cart, $request->input('code'));

    if (! $validation['valid']) {
      return back()->withErrors(['code' => $validation['message']]);
    }

    $this->attach_voucher_to_cart($cart, $validation['voucher']->id_voucher, $user->id_user);

    return back()->with('success', 'Voucher berhasil diterapkan!');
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
      return back()->withErrors($validator);
    }

    $user = $request->user();
    if (! $user) {
      return redirect()->route('login');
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

    return back()->with('success', 'Voucher dihapus dari keranjang!');
  }

  /**
   * Retrieve or initialize the active cart header for a user.
   */
  private function get_or_create_user_cart(User $user): Cart
  {
    $cart = Cart::where('user_id', $user->id_user)->first();

    if (! $cart) {
      $cart = Cart::create([
        'id_cart'    => strtotime(now()) . uniqid(),
        'user_id'    => $user->id_user,
        'created_by' => $user->id_user,
      ]);
    }

    return $cart;
  }

  /**
   * Attach or restore a voucher pivot record on the authenticated user's cart.
   */
  private function attach_voucher_to_cart(Cart $cart, string $voucher_id, string $user_id): void
  {
    $existing_pivot = CartVoucher::withTrashed()
      ->where('cart_id', $cart->id_cart)->where('voucher_id', $voucher_id)->first();

    if ($existing_pivot && $existing_pivot->trashed()) {
      $existing_pivot->restore();
      $existing_pivot->deleted_by = null;
      $existing_pivot->updated_by = $user_id;
      $existing_pivot->save();
    } elseif (! $existing_pivot) {
      CartVoucher::create([
        'id_cart_voucher' => strtotime(now()) . uniqid(),
        'cart_id'         => $cart->id_cart,
        'voucher_id'      => $voucher_id,
        'created_by'      => $user_id,
      ]);
    }
  }
}
