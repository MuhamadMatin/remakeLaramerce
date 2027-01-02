<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\CheckoutItem;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
  /**
   * Display a paginated listing of customers scoped by actor role.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', 'customer');

    /** @var User $actor */
    $actor            = Auth::user();
    $is_admin         = $actor->hasRole('admin');
    $customer_role_id = Role::where('slug', 'customer')->value('id_role');
    $owned_store_ids  = $is_admin
      ? []
      : $actor->owners()->whereNotNull('store_id')->pluck('store_id')->all();

    $query = User::select([
      'id_user',
      'role_id',
      'name',
      'username',
      'email',
      'number_phone',
      'provider_auth',
      'created_at',
      'deleted_at',
      'deleted_by',
    ])->where('role_id', $customer_role_id);

    // Owner hanya melihat customer yang pernah bertransaksi di tokonya
    if (! $is_admin) {
      if (empty($owned_store_ids)) {
        $query->whereRaw('1 = 0');
      } else {
        $store_customer_ids = Checkout::select('checkouts.user_id')
          ->join('checkout_items', 'checkout_items.checkout_id', '=', 'checkouts.id_checkout')
          ->whereNull('checkout_items.deleted_at')
          ->whereIn('checkout_items.store_id', $owned_store_ids)
          ->distinct();

        $query->whereIn('id_user', $store_customer_ids);
      }
    }

    // Deleted records filter (audit permission required)
    if ($actor->hasPermission('records.view_deleted')) {
      if ($request->deleted_records === 'with') {
        $query->withTrashed();
      } elseif ($request->deleted_records === 'only') {
        $query->onlyTrashed();
      }
    }

    // Search filter
    if ($request->filled('search')) {
      $search_term = trim($request->search);

      if (strlen($search_term) >= 3) {
        $query->whereFullText(['name', 'username', 'email', 'number_phone'], $search_term);
      } else {
        $query->where(function ($sub_query) use ($search_term) {
          $sub_query->where('name', 'like', "{$search_term}%")
            ->orWhere('username', 'like', "{$search_term}%")
            ->orWhere('email', 'like', "{$search_term}%")
            ->orWhere('number_phone', 'like', "{$search_term}%");
        });
      }
    }

    // Provider filter
    if ($request->filled('provider_auth') && in_array($request->provider_auth, ['email', 'google'], true)) {
      $query->where('provider_auth', $request->provider_auth);
    }

    // Date range filter
    if ($request->filled('date_from')) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->filled('date_to')) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    // Safe sorting
    $sort_key       = $request->sort ?? 'created_at';
    $sort_direction = strtolower($request->direction ?? 'desc') === 'asc' ? 'asc' : 'desc';
    $allowed_sorts  = ['name', 'username', 'email', 'number_phone', 'provider_auth', 'created_at', 'deleted_at'];

    if (in_array($sort_key, $allowed_sorts, true)) {
      $query->orderBy($sort_key, $sort_direction);
    } else {
      $query->orderBy('created_at', 'desc');
    }

    $per_page  = max(1, min(100, (int) ($request->per_page ?? 10)));
    $customers = $query->paginate($per_page)->withQueryString();

    // Hitung Orders Count & Total Spent hanya untuk baris pada halaman aktif
    $page_user_ids = $customers->getCollection()->pluck('id_user')->all();
    $order_stats   = collect();

    if (! empty($page_user_ids)) {
      if ($is_admin) {
        $order_stats = Checkout::selectRaw("
            user_id,
            COUNT(*) as orders_count,
            COALESCE(SUM(CASE WHEN status != 'canceled' THEN total_price ELSE 0 END), 0) as total_spent
          ")
          ->whereIn('user_id', $page_user_ids)
          ->groupBy('user_id')
          ->get()
          ->keyBy('user_id');
      } elseif (! empty($owned_store_ids)) {
        $order_stats = CheckoutItem::selectRaw("
            checkouts.user_id,
            COUNT(DISTINCT checkouts.id_checkout) as orders_count,
            COALESCE(SUM(CASE WHEN checkouts.status != 'canceled' THEN checkout_items.subtotal ELSE 0 END), 0) as total_spent
          ")
          ->join('checkouts', 'checkouts.id_checkout', '=', 'checkout_items.checkout_id')
          ->whereNull('checkouts.deleted_at')
          ->whereIn('checkouts.user_id', $page_user_ids)
          ->whereIn('checkout_items.store_id', $owned_store_ids)
          ->groupBy('checkouts.user_id')
          ->get()
          ->keyBy('user_id');
      }
    }

    $customers->getCollection()->transform(function (User $customer) use ($order_stats) {
      $stat = $order_stats->get($customer->id_user);
      $customer->setAttribute('orders_count', $stat ? $stat->orders_count : 0);
      $customer->setAttribute('total_spent', $stat ? round($stat->total_spent, 2) : 0);
      return $customer;
    });

    $default_filters = [
      'search'          => '',
      'provider_auth'   => '',
      'sort'            => $request->sort ?? '',
      'direction'       => $request->direction ?? '',
      'per_page'        => $request->per_page ?? '',
      'date_from'       => '',
      'date_to'         => '',
      'deleted_records' => '',
    ];

    return Inertia('Dashboard/Customers/index', [
      'customers' => $customers,
      'is_admin'  => $is_admin,
      'filters'   => array_merge($default_filters, $request->only(array_keys($default_filters))),
    ]);
  }

  /**
   * Show the form for creating a new customer account.
   */
  public function create()
  {
    Gate::authorize('create', 'customer');

    return Inertia('Dashboard/Customers/add');
  }

  /**
   * Store a newly created customer account in users table with customer role.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', 'customer');

    $payload                 = $request->all();
    $payload['number_phone'] = $request->input('number_phone', $request->input('phone'));
    $payload['username']     = Str::slug(($request->input('username') ?: $request->input('name')), '_');

    $validator = Validator::make($payload, [
      'name'         => 'required|string|max:255',
      'username'     => 'required|string|max:255|unique:users,username',
      'email'        => 'required|email|max:255|unique:users,email',
      'number_phone' => 'nullable|string|min:10|max:20',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.customers.create')->withErrors($validator)->withInput();
    }

    $customer_role_id = Role::where('slug', 'customer')->value('id_role');

    DB::beginTransaction();
    try {
      User::create([
        'id_user'       => Str::orderedUuid()->toString(),
        'role_id'       => $customer_role_id,
        'name'          => $request->name,
        'username'      => $payload['username'],
        'email'         => $request->email,
        'number_phone'  => $payload['number_phone'],
        'password'      => Hash::make(env('NEW_USER_PASSWORD', 'passworduser')),
        'provider_auth' => 'email',
        'created_by'    => Auth::id(),
        'updated_by'    => Auth::id(),
      ]);

      DB::commit();

      if ($request->boolean('create_another')) {
        return redirect()->route('dashboard.customers.create')->with('success', 'Customer berhasil ditambahkan.');
      }

      return redirect()->route('dashboard.customers.index')->with('success', 'Customer berhasil ditambahkan.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.create')->with('error', 'Gagal menambahkan customer.');
    }
  }

  /**
   * Display customer details (read-only account), shipping addresses, and checkout history.
   */
  public function show(User $customer)
  {
    Gate::authorize('show', ['customer', $customer]);

    /** @var User $actor */
    $actor    = Auth::user();
    $is_admin = $actor->hasRole('admin');

    if ($customer->trashed() && ! $actor->hasPermission('records.view_deleted')) {
      abort(404);
    }

    $customer->load('role:id_role,name,slug');

    $addresses = UserAddress::select([
      'id_user_address',
      'address',
      'zip_code',
      'province_id',
      'city_id',
      'subdistrict_id',
      'is_primary',
      'label',
      'user_id',
      'created_at',
    ])
      ->where('user_id', $customer->id_user)
      ->orderByDesc('is_primary')
      ->orderByDesc('created_at')
      ->get();

    if ($is_admin) {
      $checkouts = Checkout::select([
        'id_checkout',
        'checkout_code',
        'source',
        'shipping_method',
        'payment_method',
        'payment_status',
        'total_price',
        'status',
        'created_at',
      ])
        ->withCount('items')
        ->where('user_id', $customer->id_user)
        ->orderByDesc('created_at')
        ->limit(20)
        ->get();

      $stats_row = Checkout::selectRaw("
          COUNT(*) as orders_count,
          SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed_orders_count,
          COALESCE(SUM(CASE WHEN status != 'canceled' THEN total_price ELSE 0 END), 0) as total_spent
        ")
        ->where('user_id', $customer->id_user)
        ->first();
    } else {
      $owned_store_ids = $actor->owners()->whereNotNull('store_id')->pluck('store_id')->all();

      $checkouts = Checkout::select([
        'checkouts.id_checkout',
        'checkouts.checkout_code',
        'checkouts.source',
        'checkouts.shipping_method',
        'checkouts.payment_method',
        'checkouts.payment_status',
        'checkouts.total_price',
        'checkouts.status',
        'checkouts.created_at',
      ])
        ->selectRaw('COUNT(checkout_items.id_checkout_item) as items_count, COALESCE(SUM(checkout_items.subtotal), 0) as store_subtotal')
        ->join('checkout_items', 'checkout_items.checkout_id', '=', 'checkouts.id_checkout')
        ->whereNull('checkout_items.deleted_at')
        ->where('checkouts.user_id', $customer->id_user)
        ->whereIn('checkout_items.store_id', $owned_store_ids)
        ->groupBy(
          'checkouts.id_checkout',
          'checkouts.checkout_code',
          'checkouts.source',
          'checkouts.shipping_method',
          'checkouts.payment_method',
          'checkouts.payment_status',
          'checkouts.total_price',
          'checkouts.status',
          'checkouts.created_at'
        )
        ->orderByDesc('checkouts.created_at')
        ->limit(20)
        ->get();

      $stats_row = CheckoutItem::selectRaw("
          COUNT(DISTINCT checkouts.id_checkout) as orders_count,
          COUNT(DISTINCT CASE WHEN checkouts.status = 'delivered' THEN checkouts.id_checkout END) as completed_orders_count,
          COALESCE(SUM(CASE WHEN checkouts.status != 'canceled' THEN checkout_items.subtotal ELSE 0 END), 0) as total_spent
        ")
        ->join('checkouts', 'checkouts.id_checkout', '=', 'checkout_items.checkout_id')
        ->whereNull('checkouts.deleted_at')
        ->where('checkouts.user_id', $customer->id_user)
        ->whereIn('checkout_items.store_id', $owned_store_ids)
        ->first();
    }

    $stats = [
      'orders_count'           => $stats_row?->orders_count ?? 0,
      'completed_orders_count' => $stats_row?->completed_orders_count ?? 0,
      'total_spent'            => round($stats_row?->total_spent ?? 0, 2),
      'addresses_count'        => $addresses->count(),
    ];

    return Inertia('Dashboard/Customers/show', [
      'customer'  => $customer,
      'addresses' => $addresses,
      'checkouts' => $checkouts,
      'stats'     => $stats,
      'is_admin'  => $is_admin,
    ]);
  }

  /**
   * Store a new shipping address for the specified customer (admin only).
   */
  public function store_address(Request $request, User $customer)
  {
    Gate::authorize('update', ['customer', $customer]);

    $validator = Validator::make($request->all(), [
      'label'          => 'nullable|string|max:50',
      'address'        => 'required|string|max:255',
      'zip_code'       => 'required|string|max:20',
      'province_id'    => 'required|string|max:100',
      'city_id'        => 'required|string|max:100',
      'subdistrict_id' => 'required|string|max:100',
      'is_primary'     => 'nullable|boolean',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.customers.show', $customer->username)->withErrors($validator)->withInput();
    }

    DB::beginTransaction();
    try {
      $has_existing = UserAddress::where('user_id', $customer->id_user)->exists();
      $is_primary   = $request->boolean('is_primary') || ! $has_existing;

      if ($is_primary) {
        UserAddress::where('user_id', $customer->id_user)->update([
          'is_primary' => false,
          'updated_by' => Auth::id(),
        ]);
      }

      UserAddress::create([
        'id_user_address' => Str::orderedUuid()->toString(),
        'user_id'         => $customer->id_user,
        'label'           => $request->filled('label') ? trim($request->label) : 'home',
        'address'         => trim($request->address),
        'zip_code'        => trim($request->zip_code),
        'province_id'     => trim($request->province_id),
        'city_id'         => trim($request->city_id),
        'subdistrict_id'  => trim($request->subdistrict_id),
        'is_primary'      => $is_primary,
        'created_by'      => Auth::id(),
        'updated_by'      => Auth::id(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.customers.show', $customer->username)->with('success', 'Alamat customer berhasil ditambahkan.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.show', $customer->username)->with('error', 'Gagal menambahkan alamat customer.');
    }
  }

  /**
   * Update an existing shipping address for the specified customer (admin only).
   */
  public function update_address(Request $request, User $customer, UserAddress $address)
  {
    Gate::authorize('update', ['customer', $customer]);

    if ($address->user_id !== $customer->id_user) {
      abort(404);
    }

    $validator = Validator::make($request->all(), [
      'label'          => 'nullable|string|max:50',
      'address'        => 'required|string|max:255',
      'zip_code'       => 'required|string|max:20',
      'province_id'    => 'required|string|max:100',
      'city_id'        => 'required|string|max:100',
      'subdistrict_id' => 'required|string|max:100',
      'is_primary'     => 'nullable|boolean',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.customers.show', $customer->username)->withErrors($validator)->withInput();
    }

    DB::beginTransaction();
    try {
      $is_primary = $request->boolean('is_primary');

      if ($is_primary) {
        UserAddress::where('user_id', $customer->id_user)
          ->where('id_user_address', '!=', $address->id_user_address)
          ->update([
            'is_primary' => false,
            'updated_by' => Auth::id(),
          ]);
      }

      $address->update([
        'label'          => $request->filled('label') ? trim($request->label) : null,
        'address'        => trim($request->address),
        'zip_code'       => trim($request->zip_code),
        'province_id'    => trim($request->province_id),
        'city_id'        => trim($request->city_id),
        'subdistrict_id' => trim($request->subdistrict_id),
        'is_primary'     => $is_primary,
        'updated_by'     => Auth::id(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.customers.show', $customer->username)->with('success', 'Alamat customer berhasil diperbarui.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.show', $customer->username)->with('error', 'Gagal memperbarui alamat customer.');
    }
  }

  /**
   * Soft delete a shipping address and promote another address if primary was deleted.
   */
  public function destroy_address(User $customer, UserAddress $address)
  {
    Gate::authorize('update', ['customer', $customer]);

    if ($address->user_id !== $customer->id_user) {
      abort(404);
    }

    DB::beginTransaction();
    try {
      $was_primary         = $address->is_primary;
      $address->is_primary = false;
      $address->deleted_by = Auth::id();
      $address->save();
      $address->delete();

      if ($was_primary) {
        $next_address = UserAddress::where('user_id', $customer->id_user)
          ->orderByDesc('created_at')
          ->first();

        if ($next_address) {
          $next_address->update([
            'is_primary' => true,
            'updated_by' => Auth::id(),
          ]);
        }
      }

      DB::commit();
      return redirect()->route('dashboard.customers.show', $customer->username)->with('success', 'Alamat customer berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.show', $customer->username)->with('error', 'Gagal menghapus alamat customer.');
    }
  }

  /**
   * Soft delete the specified customer account.
   */
  public function destroy(User $customer)
  {
    Gate::authorize('delete', ['customer', $customer]);

    DB::beginTransaction();
    try {
      $customer->deleted_by = Auth::id();
      $customer->save();
      $customer->delete();

      DB::commit();
      return redirect()->route('dashboard.customers.index')->with('success', 'Customer berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.index')->withErrors(['error' => 'Gagal menghapus customer.']);
    }
  }

  /**
   * Soft delete multiple selected customer accounts.
   */
  public function bulk_destroy(Request $request)
  {
    Gate::authorize('deleteAny', 'customer');

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.customers.index')->withErrors($validator);
    }

    /** @var User $actor */
    $actor            = Auth::user();
    $customer_role_id = Role::where('slug', 'customer')->value('id_role');

    DB::beginTransaction();
    try {
      User::where('role_id', $customer_role_id)
        ->where(function ($sub_query) use ($request) {
          $sub_query->whereIn('id_user', $request->ids)
            ->orWhereIn('username', $request->ids);
        })
        ->where('id_user', '!=', $actor->id_user)
        ->update([
          'deleted_at' => now(),
          'deleted_by' => Auth::id(),
        ]);

      DB::commit();
      return redirect()->route('dashboard.customers.index')->with('success', 'Customer terpilih berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.index')->withErrors(['error' => 'Gagal menghapus customer terpilih.']);
    }
  }

  /**
   * Permanently delete a customer account (admin only).
   */
  public function hard_destroy(User $customer)
  {
    Gate::authorize('forceDelete', ['customer', $customer]);

    if (Checkout::withTrashed()->where('user_id', $customer->id_user)->exists()) {
      return redirect()->route('dashboard.customers.index')->withErrors([
        'error' => 'Customer tidak dapat dihapus permanen karena masih memiliki riwayat transaksi checkout.',
      ]);
    }

    DB::beginTransaction();
    try {
      $customer->forceDelete();
      DB::commit();

      return redirect()->route('dashboard.customers.index')->with('success', 'Customer berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.index')->withErrors(['error' => 'Gagal menghapus permanen customer.']);
    }
  }

  /**
   * Permanently delete multiple selected customer accounts without checkout history (admin only).
   */
  public function bulk_hard_destroy(Request $request)
  {
    Gate::authorize('forceDeleteAny', 'customer');

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.customers.index')->withErrors($validator);
    }

    /** @var User $actor */
    $actor            = Auth::user();
    $customer_role_id = Role::where('slug', 'customer')->value('id_role');

    DB::beginTransaction();
    try {
      $target_ids = User::withTrashed()
        ->where('role_id', $customer_role_id)
        ->where(function ($sub_query) use ($request) {
          $sub_query->whereIn('id_user', $request->ids)
            ->orWhereIn('username', $request->ids);
        })
        ->where('id_user', '!=', $actor->id_user)
        ->pluck('id_user')
        ->all();

      $protected_ids = Checkout::withTrashed()
        ->whereIn('user_id', $target_ids)
        ->distinct()
        ->pluck('user_id')
        ->all();

      $deletable_ids = array_values(array_diff($target_ids, $protected_ids));

      if (! empty($deletable_ids)) {
        User::withTrashed()->whereIn('id_user', $deletable_ids)->forceDelete();
      }

      DB::commit();

      if (! empty($protected_ids)) {
        return redirect()->route('dashboard.customers.index')->with(
          'success',
          'Sebagian customer berhasil dihapus permanen. Customer yang memiliki riwayat transaksi checkout dilewati.'
        );
      }

      return redirect()->route('dashboard.customers.index')->with('success', 'Customer terpilih berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.index')->withErrors(['error' => 'Gagal menghapus permanen customer terpilih.']);
    }
  }

  /**
   * Reset password for a single customer account.
   */
  public function reset_password(Request $request, User $customer)
  {
    Gate::authorize('resetPassword', 'customer');

    if (! $customer->hasRole('customer')) {
      abort(403);
    }

    DB::beginTransaction();
    try {
      $customer->password   = Hash::make(env('RESET_PASSWORD', 'passwordglobal'));
      $customer->updated_by = Auth::id();
      $customer->save();

      DB::commit();

      if ($request->input('redirect_to') === 'show') {
        return redirect()
          ->route('dashboard.customers.show', ['customer' => $customer->username])
          ->with('success', 'Password customer berhasil direset.');
      }

      return redirect()
        ->route('dashboard.customers.index')
        ->with('success', 'Password customer berhasil direset.');
    } catch (\Throwable $e) {
      DB::rollBack();

      if ($request->input('redirect_to') === 'show') {
        return redirect()
          ->route('dashboard.customers.show', ['customer' => $customer->username])
          ->withErrors(['error' => 'Gagal reset password customer.']);
      }

      return redirect()
        ->route('dashboard.customers.index')
        ->withErrors(['error' => 'Gagal reset password customer.']);
    }
  }

  /**
   * Bulk reset password for multiple customer accounts.
   */
  public function bulk_reset_password(Request $request)
  {
    Gate::authorize('resetPassword', 'customer');

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.customers.index')->withErrors($validator);
    }

    $customer_role_id = Role::where('slug', 'customer')->value('id_role');

    DB::beginTransaction();
    try {
      User::where('role_id', $customer_role_id)
        ->where(function ($sub_query) use ($request) {
          $sub_query->whereIn('id_user', $request->ids)
            ->orWhereIn('username', $request->ids);
        })
        ->update([
          'password'   => Hash::make(env('RESET_PASSWORD', 'passwordglobal')),
          'updated_by' => Auth::id(),
        ]);

      DB::commit();
      return redirect()->route('dashboard.customers.index')->with('success', 'Password customer terpilih berhasil direset.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.customers.index')->withErrors(['error' => 'Gagal reset password customer terpilih.']);
    }
  }
}
