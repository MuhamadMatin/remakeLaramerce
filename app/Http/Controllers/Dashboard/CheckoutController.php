<?php
namespace App\Http\Controllers\Dashboard;

use App\Helpers\DiscountHelper;
use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\CheckoutItem;
use App\Models\CheckoutVoucher;
use App\Models\Owner;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
  private const SHIPPING_METHODS = [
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

  private const SHIPPING_COSTS = [
    'regular'  => 0.0,
    'express'  => 15.0,
    'same_day' => 30.0,
  ];

  private const PAYMENT_METHODS = [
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

  private const CHECKOUT_STATUSES = ['new', 'processing', 'shipped', 'delivered', 'canceled'];

  private const PAYMENT_STATUSES = ['unpaid', 'paid', 'refunded'];

  /**
   * Display a paginated card listing of checkouts scoped by role.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', Checkout::class);

    [$actor, $is_admin, $owned_store_ids] = $this->resolve_actor_scope();

    $status_counts = $this->get_status_counts($actor, $is_admin, $owned_store_ids);

    $query = Checkout::select([
      'id_checkout',
      'checkout_code',
      'user_id',
      'source',
      'recipient_name',
      'recipient_phone',
      'recipient_email',
      'shipping_method',
      'shipping_cost',
      'payment_method',
      'payment_status',
      'subtotal',
      'product_discount_total',
      'voucher_discount_total',
      'total_price',
      'status',
      'created_at',
      'deleted_at',
      'deleted_by',
    ]);

    $this->apply_store_scope($query, $is_admin, $owned_store_ids);

    // Deleted records filter (audit permission required)
    if ($actor->hasPermission('records.view_deleted')) {
      if ($request->deleted_records === 'with') {
        $query->withTrashed();
      } elseif ($request->deleted_records === 'only') {
        $query->onlyTrashed();
      }
    }

    // Status filter
    $selected_status = $request->input('status', 'all');
    if (! in_array($selected_status, self::CHECKOUT_STATUSES, true)) {
      $selected_status = 'all';
    }
    if ($selected_status !== 'all') {
      $query->where('status', $selected_status);
    }

    // Payment status filter
    if ($request->filled('payment_status') && in_array($request->payment_status, self::PAYMENT_STATUSES, true)) {
      $query->where('payment_status', $request->payment_status);
    }

    // Search filter using FULLTEXT and unique code prefix
    if ($request->filled('search')) {
      $search_term = trim($request->search);

      $query->where(function ($sub_query) use ($search_term) {
        if (strlen($search_term) >= 3) {
          $sub_query->whereFullText(['checkout_code', 'recipient_name'], $search_term)
            ->orWhere('checkout_code', 'like', "{$search_term}%");
        } else {
          $sub_query->where('checkout_code', 'like', "{$search_term}%")
            ->orWhere('recipient_name', 'like', "{$search_term}%");
        }
      });
    }

    if ($request->filled('date_from')) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->filled('date_to')) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    // Safe sorting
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

    $per_page = max(1, min(50, (int) ($request->per_page ?? 10)));

    // Use cached status counts when no heavy filter is active to avoid COUNT(*) over 450k rows
    $has_heavy_filter = $request->filled('search')
      || $request->filled('payment_status')
      || $request->filled('date_from')
      || $request->filled('date_to')
      || $request->filled('deleted_records');

    if (! $has_heavy_filter) {
      $total_rows   = $selected_status === 'all' ? $status_counts['all'] : ($status_counts[$selected_status] ?? 0);
      $current_page = max(1, (int) $request->input('page', 1));
      $items        = $query->skip(($current_page - 1) * $per_page)->take($per_page)->get();

      $checkouts = new LengthAwarePaginator(
        $items,
        $total_rows,
        $per_page,
        $current_page,
        ['path' => $request->url(), 'query' => $request->query()]
      );
    } else {
      $checkouts = $query->paginate($per_page)->withQueryString();
    }

    // Eager load items only for active page rows, scoped by store for owner role
    $checkouts->getCollection()->load([
      'items' => function ($item_query) use ($is_admin, $owned_store_ids) {
        $item_query->select([
          'id_checkout_item',
          'checkout_id',
          'store_id',
          'product_name',
          'variant_name',
          'color',
          'size',
          'sku',
          'image_path',
          'qty',
          'price_unit',
          'discount_unit',
          'final_price_unit',
          'subtotal',
        ])->with('store:id_store,name');

        if (! $is_admin) {
          $item_query->whereIn('store_id', $owned_store_ids);
        }
      },
    ]);

    $checkouts->getCollection()->transform(function (Checkout $checkout) {
      $all_items      = $checkout->items;
      $items_count    = $all_items->count();
      $scoped_qty     = (int) $all_items->sum('qty');
      $scoped_total   = round((float) $all_items->sum('subtotal'), 2);
      $scoped_disc    = round((float) $all_items->sum(fn ($item) => $item->discount_unit * $item->qty), 2);
      $preview_items  = $all_items->take(3)->values();

      $checkout->setRelation('items', $preview_items);
      $checkout->setAttribute('items_count', $items_count);
      $checkout->setAttribute('scoped_qty_total', $scoped_qty);
      $checkout->setAttribute('scoped_subtotal', $scoped_total);
      $checkout->setAttribute('scoped_discount_total', $scoped_disc);

      return $checkout;
    });

    $default_filters = [
      'search'          => '',
      'status'          => $selected_status,
      'payment_status'  => '',
      'sort'            => $sort_key,
      'per_page'        => $per_page,
      'date_from'       => '',
      'date_to'         => '',
      'deleted_records' => '',
    ];

    return Inertia('Dashboard/Checkouts/index', [
      'checkouts'        => $checkouts,
      'status_counts'    => $status_counts,
      'payment_statuses' => self::PAYMENT_STATUSES,
      'is_admin'         => $is_admin,
      'filters'          => array_merge($default_filters, $request->only(array_keys($default_filters))),
    ]);
  }

  /**
   * Search customers lightly for manual checkout creation.
   */
  public function search_users(Request $request)
  {
    Gate::authorize('create', Checkout::class);
    $this->resolve_actor_scope();

    $keyword = trim($request->input('q', '') ?? '');

    $query = User::select(['id_user', 'name', 'username', 'email', 'number_phone']);

    if ($keyword !== '') {
      $query->where(function ($sub_query) use ($keyword) {
        if (strlen($keyword) >= 3) {
          $sub_query->whereFullText(['name', 'username', 'email', 'number_phone'], $keyword);
        } else {
          $sub_query->where('name', 'like', "{$keyword}%")
            ->orWhere('username', 'like', "{$keyword}%")
            ->orWhere('email', 'like', "{$keyword}%")
            ->orWhere('number_phone', 'like', "{$keyword}%");
        }
      });
    }

    return response()->json([
      'users' => $query->orderBy('name', 'asc')->limit(20)->get(),
    ]);
  }

  /**
   * Fetch saved shipping addresses for a selected customer.
   */
  public function user_addresses(User $user)
  {
    Gate::authorize('create', Checkout::class);
    $this->resolve_actor_scope();

    $addresses = UserAddress::select([
      'id_user_address',
      'address',
      'zip_code',
      'label',
      'is_primary',
    ])
      ->where('user_id', $user->id_user)
      ->orderByDesc('is_primary')
      ->orderBy('created_at', 'asc')
      ->get();

    return response()->json([
      'addresses' => $addresses,
    ]);
  }

  /**
   * Search active product variants lightly for manual checkout creation.
   */
  public function search_variants(Request $request)
  {
    Gate::authorize('create', Checkout::class);
    [, $is_admin, $owned_store_ids] = $this->resolve_actor_scope();

    $keyword = trim($request->input('q', '') ?? '');

    $query = ProductVariant::query()
      ->select([
        'product_variants.id_product_variant',
        'product_variants.product_id',
        'product_variants.name',
        'product_variants.sku',
        'product_variants.price',
        'product_variants.stock',
        'product_variants.color',
        'product_variants.size',
        'product_variants.is_variant_active',
      ])
      ->join('products', 'products.id_product', '=', 'product_variants.product_id')
      ->where('product_variants.is_variant_active', true)
      ->where('product_variants.stock', '>', 0)
      ->whereNull('products.deleted_at')
      ->where('products.is_active', true);

    if (! $is_admin) {
      $query->whereIn('products.store_id', $owned_store_ids);
    }

    if ($keyword !== '') {
      $query->where(function ($sub_query) use ($keyword) {
        if (strlen($keyword) >= 3) {
          $sub_query->whereFullText(
            ['product_variants.name', 'product_variants.slug', 'product_variants.sku', 'product_variants.color', 'product_variants.size'],
            $keyword
          )->orWhere('product_variants.sku', 'like', "{$keyword}%");
        } else {
          $sub_query->where('product_variants.sku', 'like', "{$keyword}%")
            ->orWhere('product_variants.name', 'like', "{$keyword}%");
        }
      });
    }

    $variants = $query
      ->orderBy('product_variants.created_at', 'desc')
      ->limit(20)
      ->get();

    $variants->load([
      'product:id_product,name,store_id',
      'product.store:id_store,name',
      'primary_image:id_product_image,product_variant_id,image_path,is_primary',
      'discount_product_variants:id_discount_product_variant,product_discount_id,product_variant_id',
      'discount_product_variants.product_discount:id_product_discount,store_id,name,discount_type,discount_value,is_active,start_date,end_date,deleted_at',
    ]);

    $now     = now();
    $payload = $variants->map(function (ProductVariant $variant) use ($now) {
      $discount = DiscountHelper::resolve_variant_discount($variant, $now);

      return [
        'id_product_variant' => $variant->id_product_variant,
        'product_id'         => $variant->product_id,
        'product_name'       => $variant->product?->name ?? '-',
        'store_id'           => $variant->product?->store_id,
        'store_name'         => $variant->product?->store?->name ?? '-',
        'name'               => $variant->name,
        'sku'                => $variant->sku,
        'color'              => $variant->color,
        'size'               => $variant->size,
        'stock'              => (int) $variant->stock,
        'price'              => (float) $discount['base_price'],
        'discount_unit'      => (float) $discount['discount_amount'],
        'final_price'        => (float) $discount['final_price'],
        'image_path'         => $variant->primary_image?->image_path ?? '',
      ];
    })->values();

    return response()->json([
      'variants' => $payload,
    ]);
  }

  /**
   * Show the form for creating a manual checkout.
   */
  public function create()
  {
    Gate::authorize('create', Checkout::class);
    [, $is_admin] = $this->resolve_actor_scope();

    $users = User::select(['id_user', 'name', 'username', 'email', 'number_phone'])
      ->orderBy('name', 'asc')
      ->limit(10)
      ->get();

    return Inertia('Dashboard/Checkouts/add', [
      'users'             => $users,
      'shipping_methods'  => self::SHIPPING_METHODS,
      'payment_methods'   => self::PAYMENT_METHODS,
      'payment_statuses'  => self::PAYMENT_STATUSES,
      'checkout_statuses' => array_values(array_filter(self::CHECKOUT_STATUSES, fn ($status) => $status !== 'canceled')),
      'is_admin'          => $is_admin,
    ]);
  }

  /**
   * Store a manually created checkout, calculate discounts server-side, and decrement stock.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Checkout::class);
    [$actor, $is_admin, $owned_store_ids] = $this->resolve_actor_scope();

    $allowed_create_statuses = array_values(array_filter(self::CHECKOUT_STATUSES, fn ($status) => $status !== 'canceled'));

    $validator = Validator::make($request->all(), [
      'user_id'                   => ['required', 'string', Rule::exists('users', 'id_user')->whereNull('deleted_at')],
      'user_address_id'           => ['nullable', 'string', Rule::exists('user_addresses', 'id_user_address')->whereNull('deleted_at')],
      'recipient_name'            => 'required|string|max:255',
      'recipient_phone'           => 'nullable|string|max:30',
      'recipient_email'           => 'nullable|email|max:255',
      'shipping_address'          => 'required|string',
      'shipping_zip_code'         => 'nullable|string|max:20',
      'shipping_label'            => 'nullable|string|max:50',
      'shipping_method'           => ['required', 'string', Rule::in(array_keys(self::SHIPPING_COSTS))],
      'payment_method'            => ['required', 'string', Rule::in(['bank_transfer', 'ewallet', 'card'])],
      'payment_status'            => ['required', 'string', Rule::in(self::PAYMENT_STATUSES)],
      'status'                    => ['required', 'string', Rule::in($allowed_create_statuses)],
      'notes'                     => 'nullable|string|max:1000',
      'items'                     => 'required|array|min:1',
      'items.*.product_variant_id' => 'required|string|distinct|exists:product_variants,id_product_variant',
      'items.*.qty'               => 'required|integer|min:1',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.checkouts.create')->withErrors($validator)->withInput();
    }

    try {
      $affected_store_ids = [];

      $checkout = DB::transaction(function () use ($request, $actor, $is_admin, $owned_store_ids, &$affected_store_ids) {
        $address_id = null;
        if ($request->filled('user_address_id')) {
          $address = UserAddress::where('id_user_address', $request->user_address_id)
            ->where('user_id', $request->user_id)
            ->first();

          if (! $address) {
            throw ValidationException::withMessages([
              'user_address_id' => 'Alamat yang dipilih tidak dimiliki oleh customer tersebut.',
            ]);
          }
          $address_id = $address->id_user_address;
        }

        $requested_items = $request->input('items', []);
        $variant_ids     = array_column($requested_items, 'product_variant_id');

        $locked_variants = ProductVariant::with([
          'product:id_product,name,store_id,is_active',
          'primary_image:id_product_image,product_variant_id,image_path,is_primary',
          'discount_product_variants:id_discount_product_variant,product_discount_id,product_variant_id',
          'discount_product_variants.product_discount:id_product_discount,store_id,name,discount_type,discount_value,is_active,start_date,end_date,deleted_at',
        ])
          ->whereIn('id_product_variant', $variant_ids)
          ->lockForUpdate()
          ->get()
          ->keyBy('id_product_variant');

        $now                    = now();
        $subtotal               = 0.0;
        $product_discount_total = 0.0;
        $prepared_items         = [];

        foreach ($requested_items as $entry) {
          $variant_id = $entry['product_variant_id'];
          $qty        = (int) $entry['qty'];
          $variant    = $locked_variants->get($variant_id);

          if (! $variant || ! $variant->is_variant_active || ! $variant->product || ! $variant->product->is_active) {
            throw ValidationException::withMessages([
              'items' => 'Salah satu produk atau varian sudah tidak aktif.',
            ]);
          }

          if (! $is_admin && ! in_array($variant->product->store_id, $owned_store_ids, true)) {
            throw ValidationException::withMessages([
              'items' => 'Owner hanya dapat menambahkan produk dari toko miliknya sendiri.',
            ]);
          }

          if ($variant->stock < $qty) {
            $label = $variant->product->name . ' - ' . $variant->name;
            throw ValidationException::withMessages([
              'items' => "Stok {$label} tidak mencukupi. Tersisa {$variant->stock} unit.",
            ]);
          }

          $discount         = DiscountHelper::resolve_variant_discount($variant, $now);
          $price_unit       = (float) $discount['base_price'];
          $discount_unit    = (float) $discount['discount_amount'];
          $final_price_unit = (float) $discount['final_price'];
          $line_subtotal    = round($final_price_unit * $qty, 2);

          $subtotal               += $price_unit * $qty;
          $product_discount_total += $discount_unit * $qty;

          if ($variant->product->store_id) {
            $affected_store_ids[] = $variant->product->store_id;
          }

          $prepared_items[] = [
            'variant'          => $variant,
            'qty'              => $qty,
            'price_unit'       => $price_unit,
            'discount_unit'    => $discount_unit,
            'final_price_unit' => $final_price_unit,
            'subtotal'         => $line_subtotal,
          ];
        }

        $subtotal               = round($subtotal, 2);
        $product_discount_total = round($product_discount_total, 2);
        $shipping_cost          = self::SHIPPING_COSTS[$request->shipping_method];
        $total_price            = max(0, round($subtotal - $product_discount_total + $shipping_cost, 2));

        $checkout_code = sprintf('ORD-%s-%s', date('Y'), strtoupper(Str::random(6)));
        while (Checkout::withTrashed()->where('checkout_code', $checkout_code)->exists()) {
          $checkout_code = sprintf('ORD-%s-%s', date('Y'), strtoupper(Str::random(6)));
        }

        $created_checkout = Checkout::create([
          'id_checkout'            => Str::uuid7()->toString(),
          'checkout_code'          => $checkout_code,
          'user_id'                => $request->user_id,
          'user_address_id'        => $address_id,
          'cart_id'                => null,
          'source'                 => 'buy_now',
          'recipient_name'         => $request->recipient_name,
          'recipient_phone'        => $request->recipient_phone,
          'recipient_email'        => $request->recipient_email,
          'shipping_address'       => $request->shipping_address,
          'shipping_zip_code'      => $request->shipping_zip_code,
          'shipping_label'         => $request->shipping_label,
          'shipping_method'        => $request->shipping_method,
          'shipping_cost'          => $shipping_cost,
          'payment_method'         => $request->payment_method,
          'payment_status'         => $request->payment_status,
          'subtotal'               => $subtotal,
          'product_discount_total' => $product_discount_total,
          'voucher_discount_total' => 0.0,
          'total_price'            => $total_price,
          'status'                 => $request->status,
          'notes'                  => $request->notes,
          'created_by'             => $actor->id_user,
          'updated_by'             => $actor->id_user,
        ]);

        foreach ($prepared_items as $line) {
          /** @var ProductVariant $variant */
          $variant = $line['variant'];

          CheckoutItem::create([
            'id_checkout_item'   => Str::uuid7()->toString(),
            'checkout_id'        => $created_checkout->id_checkout,
            'product_variant_id' => $variant->id_product_variant,
            'product_id'         => $variant->product_id,
            'store_id'           => $variant->product?->store_id,
            'product_name'       => $variant->product?->name ?? $variant->name,
            'variant_name'       => $variant->name,
            'color'              => $variant->color,
            'size'               => $variant->size,
            'sku'                => $variant->sku,
            'image_path'         => $variant->primary_image?->image_path ?? '',
            'qty'                => $line['qty'],
            'price_unit'         => $line['price_unit'],
            'discount_unit'      => $line['discount_unit'],
            'final_price_unit'   => $line['final_price_unit'],
            'subtotal'           => $line['subtotal'],
            'created_by'         => $actor->id_user,
            'updated_by'         => $actor->id_user,
          ]);

          $variant->stock      = $variant->stock - $line['qty'];
          $variant->updated_by = $actor->id_user;
          $variant->save();
        }

        return $created_checkout;
      });

      $this->forget_status_count_cache($affected_store_ids);

      return redirect()
        ->route('dashboard.checkouts.show', $checkout->id_checkout)
        ->with('success', "Checkout {$checkout->checkout_code} berhasil dibuat.");
    } catch (ValidationException $e) {
      return redirect()->route('dashboard.checkouts.create')->withErrors($e->errors())->withInput();
    } catch (\Throwable $e) {
      return redirect()->route('dashboard.checkouts.create')->with('error', 'Gagal membuat checkout baru.');
    }
  }

  /**
   * Display the checkout detail page scoped by role.
   */
  public function show(Checkout $checkout)
  {
    Gate::authorize('show', $checkout);
    [, $is_admin, $owned_store_ids] = $this->resolve_actor_scope();

    $checkout->load([
      'user' => fn ($user_query) => $user_query->withTrashed()->select(['id_user', 'name', 'username', 'email', 'number_phone']),
      'items' => function ($item_query) use ($is_admin, $owned_store_ids) {
        $item_query->with('store:id_store,name');
        if (! $is_admin) {
          $item_query->whereIn('store_id', $owned_store_ids);
        }
      },
    ]);

    if ($is_admin) {
      $checkout->load('checkout_vouchers');
    } else {
      $checkout->setRelation('checkout_vouchers', collect());
    }

    $scoped_summary = $this->build_scoped_summary($checkout);

    return Inertia('Dashboard/Checkouts/show', [
      'checkout'       => $checkout,
      'scoped_summary' => $scoped_summary,
      'is_admin'       => $is_admin,
    ]);
  }

  /**
   * Show the form for editing checkout status, payment, notes, and shipping (admin).
   */
  public function edit(Checkout $checkout)
  {
    Gate::authorize('edit', $checkout);
    [, $is_admin, $owned_store_ids] = $this->resolve_actor_scope();

    $checkout->load([
      'user' => fn ($user_query) => $user_query->withTrashed()->select(['id_user', 'name', 'username', 'email', 'number_phone']),
      'items' => function ($item_query) use ($is_admin, $owned_store_ids) {
        $item_query->with('store:id_store,name');
        if (! $is_admin) {
          $item_query->whereIn('store_id', $owned_store_ids);
        }
      },
    ]);

    $scoped_summary = $this->build_scoped_summary($checkout);

    return Inertia('Dashboard/Checkouts/edit', [
      'checkout'          => $checkout,
      'scoped_summary'    => $scoped_summary,
      'shipping_methods'  => self::SHIPPING_METHODS,
      'payment_statuses'  => self::PAYMENT_STATUSES,
      'checkout_statuses' => self::CHECKOUT_STATUSES,
      'is_admin'          => $is_admin,
    ]);
  }

  /**
   * Update checkout status, payment status, notes, and shipping details (admin).
   */
  public function update(Request $request, Checkout $checkout)
  {
    Gate::authorize('update', $checkout);
    [$actor, $is_admin] = $this->resolve_actor_scope();

    $rules = [
      'status'         => ['required', 'string', Rule::in(self::CHECKOUT_STATUSES)],
      'payment_status' => ['required', 'string', Rule::in(self::PAYMENT_STATUSES)],
      'notes'          => 'nullable|string|max:1000',
    ];

    if ($is_admin) {
      $rules['recipient_name']    = 'required|string|max:255';
      $rules['recipient_phone']   = 'nullable|string|max:30';
      $rules['recipient_email']   = 'nullable|email|max:255';
      $rules['shipping_address']  = 'required|string';
      $rules['shipping_zip_code'] = 'nullable|string|max:20';
      $rules['shipping_label']    = 'nullable|string|max:50';
      $rules['shipping_method']   = ['required', 'string', Rule::in(array_keys(self::SHIPPING_COSTS))];
    }

    $validator = Validator::make($request->all(), $rules);

    if ($validator->fails()) {
      return redirect()->route('dashboard.checkouts.edit', $checkout->id_checkout)->withErrors($validator)->withInput();
    }

    try {
      $affected_store_ids = [];

      DB::transaction(function () use ($request, $checkout, $actor, $is_admin, &$affected_store_ids) {
        $locked_checkout = Checkout::with('items')
          ->where('id_checkout', $checkout->id_checkout)
          ->lockForUpdate()
          ->firstOrFail();

        $affected_store_ids = $locked_checkout->items->pluck('store_id')->filter()->unique()->values()->all();
        $previous_status    = $locked_checkout->status;
        $next_status        = $request->status;

        // Prevent reopening canceled checkouts to avoid double-selling restored stock
        if ($previous_status === 'canceled' && $next_status !== 'canceled') {
          throw ValidationException::withMessages([
            'status' => 'Checkout yang sudah dibatalkan tidak dapat dibuka kembali.',
          ]);
        }

        if ($next_status === 'canceled' && $previous_status !== 'canceled') {
          $this->restore_checkout_stock($locked_checkout, $actor->id_user);
        }

        $update_data = [
          'status'         => $next_status,
          'payment_status' => $request->payment_status,
          'notes'          => $request->notes,
          'updated_by'     => $actor->id_user,
        ];

        if ($is_admin) {
          $shipping_cost = self::SHIPPING_COSTS[$request->shipping_method];
          $total_price   = max(
            0,
            round(
              $locked_checkout->subtotal
              - $locked_checkout->product_discount_total
              - $locked_checkout->voucher_discount_total
              + $shipping_cost,
              2
            )
          );

          $update_data = array_merge($update_data, [
            'recipient_name'    => $request->recipient_name,
            'recipient_phone'   => $request->recipient_phone,
            'recipient_email'   => $request->recipient_email,
            'shipping_address'  => $request->shipping_address,
            'shipping_zip_code' => $request->shipping_zip_code,
            'shipping_label'    => $request->shipping_label,
            'shipping_method'   => $request->shipping_method,
            'shipping_cost'     => $shipping_cost,
            'total_price'       => $total_price,
          ]);
        }

        $locked_checkout->update($update_data);
      });

      $this->forget_status_count_cache($affected_store_ids);

      return redirect()->route('dashboard.checkouts.show', $checkout->id_checkout)->with('success', 'Data checkout berhasil diperbarui.');
    } catch (ValidationException $e) {
      return redirect()->route('dashboard.checkouts.edit', $checkout->id_checkout)->withErrors($e->errors())->withInput();
    } catch (\Throwable $e) {
      return redirect()->route('dashboard.checkouts.edit', $checkout->id_checkout)->with('error', 'Gagal memperbarui data checkout.');
    }
  }

  /**
   * Cancel (restoring stock if needed) and soft delete a checkout (admin only).
   */
  public function destroy(Checkout $checkout)
  {
    Gate::authorize('delete', $checkout);
    [$actor] = $this->resolve_actor_scope();

    try {
      $affected_store_ids = [];

      DB::transaction(function () use ($checkout, $actor, &$affected_store_ids) {
        $locked_checkout = Checkout::with('items')
          ->where('id_checkout', $checkout->id_checkout)
          ->lockForUpdate()
          ->firstOrFail();

        $affected_store_ids = $locked_checkout->items->pluck('store_id')->filter()->unique()->values()->all();

        if ($locked_checkout->status !== 'canceled') {
          $this->restore_checkout_stock($locked_checkout, $actor->id_user);
          $locked_checkout->status = 'canceled';
        }

        $locked_checkout->updated_by = $actor->id_user;
        $locked_checkout->deleted_by = $actor->id_user;
        $locked_checkout->save();
        $locked_checkout->delete();
      });

      $this->forget_status_count_cache($affected_store_ids);

      return redirect()->route('dashboard.checkouts.index')->with('success', 'Checkout berhasil dibatalkan dan dihapus.');
    } catch (\Throwable $e) {
      return redirect()->route('dashboard.checkouts.index')->withErrors(['error' => 'Gagal menghapus checkout.']);
    }
  }

  /**
   * Cancel (restoring stock if needed) and soft delete multiple checkouts (admin only).
   */
  public function bulk_destroy(Request $request)
  {
    Gate::authorize('deleteAny', Checkout::class);
    [$actor] = $this->resolve_actor_scope();

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.checkouts.index')->withErrors($validator);
    }

    try {
      $affected_store_ids = [];

      DB::transaction(function () use ($request, $actor, &$affected_store_ids) {
        $checkouts = Checkout::with('items')
          ->whereIn('id_checkout', $request->ids)
          ->lockForUpdate()
          ->get();

        foreach ($checkouts as $locked_checkout) {
          $affected_store_ids = array_merge(
            $affected_store_ids,
            $locked_checkout->items->pluck('store_id')->filter()->all()
          );

          if ($locked_checkout->status !== 'canceled') {
            $this->restore_checkout_stock($locked_checkout, $actor->id_user);
            $locked_checkout->status = 'canceled';
          }

          $locked_checkout->updated_by = $actor->id_user;
          $locked_checkout->deleted_by = $actor->id_user;
          $locked_checkout->save();
          $locked_checkout->delete();
        }
      });

      $this->forget_status_count_cache($affected_store_ids);

      return redirect()->route('dashboard.checkouts.index')->with('success', 'Checkout terpilih berhasil dihapus.');
    } catch (\Throwable $e) {
      return redirect()->route('dashboard.checkouts.index')->withErrors(['error' => 'Gagal menghapus checkout terpilih.']);
    }
  }

  /**
   * Permanently delete a checkout along with its items and vouchers (admin only).
   */
  public function hard_destroy(Checkout $checkout)
  {
    Gate::authorize('forceDelete', $checkout);

    try {
      $affected_store_ids = [];

      DB::transaction(function () use ($checkout, &$affected_store_ids) {
        $affected_store_ids = CheckoutItem::withTrashed()
          ->where('checkout_id', $checkout->id_checkout)
          ->pluck('store_id')
          ->filter()
          ->unique()
          ->values()
          ->all();

        CheckoutItem::withTrashed()->where('checkout_id', $checkout->id_checkout)->forceDelete();
        CheckoutVoucher::withTrashed()->where('checkout_id', $checkout->id_checkout)->forceDelete();
        $checkout->forceDelete();
      });

      $this->forget_status_count_cache($affected_store_ids);

      return redirect()->route('dashboard.checkouts.index')->with('success', 'Checkout berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      return redirect()->route('dashboard.checkouts.index')->withErrors(['error' => 'Gagal menghapus checkout secara permanen.']);
    }
  }

  /**
   * Permanently delete multiple checkouts along with their items and vouchers (admin only).
   */
  public function bulk_hard_destroy(Request $request)
  {
    Gate::authorize('forceDeleteAny', Checkout::class);

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.checkouts.index')->withErrors($validator);
    }

    try {
      $affected_store_ids = [];

      DB::transaction(function () use ($request, &$affected_store_ids) {
        $checkout_ids = Checkout::withTrashed()
          ->whereIn('id_checkout', $request->ids)
          ->pluck('id_checkout')
          ->all();

        if (count($checkout_ids) > 0) {
          $affected_store_ids = CheckoutItem::withTrashed()
            ->whereIn('checkout_id', $checkout_ids)
            ->pluck('store_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

          CheckoutItem::withTrashed()->whereIn('checkout_id', $checkout_ids)->forceDelete();
          CheckoutVoucher::withTrashed()->whereIn('checkout_id', $checkout_ids)->forceDelete();
          Checkout::withTrashed()->whereIn('id_checkout', $checkout_ids)->forceDelete();
        }
      });

      $this->forget_status_count_cache($affected_store_ids);

      return redirect()->route('dashboard.checkouts.index')->with('success', 'Checkout terpilih berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      return redirect()->route('dashboard.checkouts.index')->withErrors(['error' => 'Gagal menghapus permanen checkout terpilih.']);
    }
  }

  /**
   * Authorize dashboard access (admin or owner only) and return role scope metadata.
   *
   * @return array{0: User, 1: bool, 2: array<int, string>}
   */
  private function resolve_actor_scope(): array
  {
    /** @var User $actor */
    $actor = Auth::user();
    abort_unless($actor && $actor->hasRole(['admin', 'owner']), 403, 'Role akun Anda tidak memiliki akses ke halaman ini.');

    $is_admin        = $actor->hasRole('admin');
    $owned_store_ids = $is_admin
      ? []
      : $actor->owners()->whereNotNull('store_id')->pluck('store_id')->unique()->values()->all();

    return [$actor, $is_admin, $owned_store_ids];
  }

  /**
   * Constrain checkout queries to checkouts containing items from the owner's store(s).
   *
   * @param array<int, string> $owned_store_ids
   */
  private function apply_store_scope($query, bool $is_admin, array $owned_store_ids): void
  {
    if ($is_admin) {
      return;
    }

    $query->whereExists(function ($sub_query) use ($owned_store_ids) {
      $sub_query->select(DB::raw(1))
        ->from('checkout_items')
        ->whereColumn('checkout_items.checkout_id', 'checkouts.id_checkout')
        ->whereIn('checkout_items.store_id', $owned_store_ids)
        ->whereNull('checkout_items.deleted_at');
    });
  }

  /**
   * Cache status counts for 5 minutes to avoid scanning 450k+ rows on every page load.
   *
   * @param array<int, string> $owned_store_ids
   * @return array<string, int>
   */
  private function get_status_counts(User $actor, bool $is_admin, array $owned_store_ids): array
  {
    $empty_counts = [
      'all'        => 0,
      'new'        => 0,
      'processing' => 0,
      'shipped'    => 0,
      'delivered'  => 0,
      'canceled'   => 0,
    ];

    if (! $is_admin && empty($owned_store_ids)) {
      return $empty_counts;
    }

    $cache_key = $is_admin
      ? 'dashboard.checkouts.status_counts.admin'
      : 'dashboard.checkouts.status_counts.owner.' . $actor->id_user;

    return Cache::remember($cache_key, 300, function () use ($is_admin, $owned_store_ids, $empty_counts) {
      if ($is_admin) {
        $rows = DB::table('checkouts')
          ->select('status', DB::raw('COUNT(*) as total'))
          ->whereNull('deleted_at')
          ->groupBy('status')
          ->pluck('total', 'status');
      } else {
        $rows = DB::table('checkouts')
          ->select('checkouts.status', DB::raw('COUNT(DISTINCT checkouts.id_checkout) as total'))
          ->join('checkout_items', 'checkout_items.checkout_id', '=', 'checkouts.id_checkout')
          ->whereNull('checkouts.deleted_at')
          ->whereNull('checkout_items.deleted_at')
          ->whereIn('checkout_items.store_id', $owned_store_ids)
          ->groupBy('checkouts.status')
          ->pluck('total', 'status');
      }

      $counts = $empty_counts;
      foreach (self::CHECKOUT_STATUSES as $status) {
        $counts[$status] = (int) ($rows[$status] ?? 0);
        $counts['all']  += $counts[$status];
      }

      return $counts;
    });
  }

  /**
   * Invalidate cached status counts for admin and affected store owners.
   *
   * @param array<int, string> $store_ids
   */
  private function forget_status_count_cache(array $store_ids): void
  {
    Cache::forget('dashboard.checkouts.status_counts.admin');

    $unique_store_ids = array_values(array_unique(array_filter($store_ids)));
    if (empty($unique_store_ids)) {
      return;
    }

    $owner_user_ids = Owner::whereIn('store_id', $unique_store_ids)
      ->pluck('user_id')
      ->unique()
      ->all();

    foreach ($owner_user_ids as $owner_user_id) {
      Cache::forget('dashboard.checkouts.status_counts.owner.' . $owner_user_id);
    }
  }

  /**
   * Restore product variant stock when a checkout is canceled or soft deleted.
   */
  private function restore_checkout_stock(Checkout $locked_checkout, string $actor_id): void
  {
    foreach ($locked_checkout->items as $item) {
      if (! $item->product_variant_id) {
        continue;
      }

      $variant = ProductVariant::where('id_product_variant', $item->product_variant_id)
        ->lockForUpdate()
        ->first();

      if ($variant) {
        $variant->stock      = $variant->stock + $item->qty;
        $variant->updated_by = $actor_id;
        $variant->save();
      }
    }
  }

  /**
   * Compute item summary metrics for the loaded (role-scoped) checkout items.
   *
   * @return array{lines_count: int, qty_total: int, subtotal_before_discount: float, discount_total: float, final_subtotal: float}
   */
  private function build_scoped_summary(Checkout $checkout): array
  {
    $items                    = $checkout->items;
    $subtotal_before_discount = round((float) $items->sum(fn ($item) => $item->price_unit * $item->qty), 2);
    $discount_total           = round((float) $items->sum(fn ($item) => $item->discount_unit * $item->qty), 2);
    $final_subtotal           = round((float) $items->sum('subtotal'), 2);

    return [
      'lines_count'              => $items->count(),
      'qty_total'                => (int) $items->sum('qty'),
      'subtotal_before_discount' => $subtotal_before_discount,
      'discount_total'           => $discount_total,
      'final_subtotal'           => $final_subtotal,
    ];
  }
}
