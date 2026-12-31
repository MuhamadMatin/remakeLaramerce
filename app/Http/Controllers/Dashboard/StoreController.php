<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
  /**
   * Display a listing of stores scoped by role.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', Store::class);

    /** @var User $actor */
    $actor    = Auth::user();
    $is_admin = $actor->hasRole('admin');

    $query = Store::select([
      'id_store',
      'name',
      'email',
      'phone_number',
      'description',
      'logo_path',
      'owner_id',
      'created_at',
      'deleted_at',
      'deleted_by',
    ])->with([
      'owner' => function ($owner_query) {
        $owner_query->withTrashed()
          ->select(['id_owner', 'user_id', 'store_id'])
          ->with([
            'user' => function ($user_query) {
              $user_query->withTrashed()->select(['id_user', 'name', 'username', 'email']);
            },
          ]);
      },
    ]);

    // Role scope
    if (! $is_admin) {
      $owner_ids       = $actor->owners()->pluck('id_owner')->all();
      $owned_store_ids = $actor->owners()->whereNotNull('store_id')->pluck('store_id')->all();

      $query->where(function ($sub_query) use ($owner_ids, $owned_store_ids) {
        $sub_query->whereIn('owner_id', $owner_ids)
          ->orWhereIn('id_store', $owned_store_ids);
      });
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

      $query->where(function ($sub_query) use ($search_term) {
        if (strlen($search_term) >= 3) {
          $sub_query->whereFullText('name', $search_term)
            ->orWhere('email', 'like', "{$search_term}%")
            ->orWhere('phone_number', 'like', "{$search_term}%");
        } else {
          $sub_query->where('name', 'like', "{$search_term}%")
            ->orWhere('email', 'like', "{$search_term}%")
            ->orWhere('phone_number', 'like', "{$search_term}%");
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
    $sort_key       = $request->sort ?? 'created_at';
    $sort_direction = strtolower($request->direction ?? 'desc') === 'asc' ? 'asc' : 'desc';
    $direct_sorts   = ['name', 'email', 'phone_number', 'created_at', 'deleted_at'];

    if (in_array($sort_key, $direct_sorts, true)) {
      $query->orderBy($sort_key, $sort_direction);
    } elseif ($sort_key === 'owner') {
      $query->orderBy(
        User::select('users.name')
          ->join('owners', 'owners.user_id', '=', 'users.id_user')
          ->whereColumn('owners.id_owner', 'stores.owner_id')
          ->limit(1),
        $sort_direction
      );
    } elseif ($sort_key === 'staffs_count') {
      $query->withCount('staffs')->orderBy('staffs_count', $sort_direction);
    } else {
      $query->orderBy('created_at', 'desc');
    }

    $per_page = max(1, min(100, (int) ($request->per_page ?? 10)));
    $stores   = $query->paginate($per_page)->withQueryString();

    if ($sort_key !== 'staffs_count') {
      $stores->getCollection()->loadCount('staffs');
    }

    $default_filters = [
      'search'          => '',
      'sort'            => $request->sort ?? '',
      'direction'       => $request->direction ?? '',
      'per_page'        => $request->per_page ?? '',
      'date_from'       => '',
      'date_to'         => '',
      'deleted_records' => '',
    ];

    return Inertia('Dashboard/Stores/index', [
      'stores'   => $stores,
      'is_admin' => $is_admin,
      'filters'  => array_merge($default_filters, $request->only(array_keys($default_filters))),
    ]);
  }

  /**
   * Search store owners lightly for admin autocomplete dropdowns.
   */
  public function search_owners(Request $request)
  {
    /** @var User $actor */
    $actor = Auth::user();
    abort_unless($actor->hasRole('admin'), 403);

    $keyword = trim($request->input('q', '') ?? '');

    $query = Owner::query()
      ->select(['owners.id_owner', 'owners.user_id', 'owners.store_id'])
      ->join('users', 'users.id_user', '=', 'owners.user_id')
      ->whereNull('users.deleted_at')
      ->with([
        'user:id_user,name,username,email',
        'store:id_store,name',
      ]);

    if ($keyword !== '') {
      $query->where(function ($sub_query) use ($keyword) {
        if (strlen($keyword) >= 3) {
          $sub_query->whereFullText(['users.name', 'users.username', 'users.email', 'users.number_phone'], $keyword);
        } else {
          $sub_query->where('users.name', 'like', "{$keyword}%")
            ->orWhere('users.username', 'like', "{$keyword}%")
            ->orWhere('users.email', 'like', "{$keyword}%");
        }
      });
    }

    $owners = $query
      ->orderByRaw('owners.store_id IS NULL DESC')
      ->orderBy('users.name', 'asc')
      ->limit(20)
      ->get();

    return response()->json([
      'owners' => $owners,
    ]);
  }

  /**
   * Show the form for creating a new store.
   */
  public function create()
  {
    Gate::authorize('create', Store::class);

    /** @var User $actor */
    $actor         = Auth::user();
    $is_admin      = $actor->hasRole('admin');
    $owners        = [];
    $current_owner = null;

    if ($is_admin) {
      $owners = Owner::query()
        ->select(['owners.id_owner', 'owners.user_id', 'owners.store_id'])
        ->join('users', 'users.id_user', '=', 'owners.user_id')
        ->whereNull('users.deleted_at')
        ->with([
          'user:id_user,name,username,email',
          'store:id_store,name',
        ])
        ->orderByRaw('owners.store_id IS NULL DESC')
        ->orderBy('users.name', 'asc')
        ->limit(20)
        ->get();
    } else {
      $current_owner = [
        'name'  => $actor->name,
        'email' => $actor->email,
      ];
    }

    return Inertia('Dashboard/Stores/add', [
      'owners'        => $owners,
      'is_admin'      => $is_admin,
      'current_owner' => $current_owner,
    ]);
  }

  /**
   * Store a newly created store and synchronize owner reference.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Store::class);

    /** @var User $actor */
    $actor    = Auth::user();
    $is_admin = $actor->hasRole('admin');

    $rules = [
      'name'         => 'required|string|max:255',
      'email'        => 'required|email|max:255|unique:stores,email',
      'phone_number' => 'required|string|max:50',
      'description'  => 'required|string',
      'logo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
    ];

    if ($is_admin) {
      $rules['owner_id'] = [
        'required',
        'string',
        Rule::exists('owners', 'id_owner')->whereNull('deleted_at'),
      ];
    }

    $validator = Validator::make($request->all(), $rules);

    if ($validator->fails()) {
      return redirect()->route('dashboard.stores.create')->withErrors($validator)->withInput();
    }

    $uploaded_logo_path = '';

    DB::beginTransaction();
    try {
      if ($request->hasFile('logo')) {
        $uploaded_logo_path = $request->file('logo')->store('stores', 'public');
      }

      if ($is_admin) {
        $owner = Owner::findOrFail($request->owner_id);
      } else {
        $owner = $actor->owners()->whereNull('store_id')->first();

        if (! $owner) {
          $owner = Owner::create([
            'id_owner'   => Str::uuid7()->toString(),
            'user_id'    => $actor->id_user,
            'store_id'   => null,
            'created_by' => $actor->id_user,
            'updated_by' => $actor->id_user,
          ]);
        }
      }

      $store = Store::create([
        'id_store'     => Str::uuid7()->toString(),
        'name'         => $request->name,
        'email'        => $request->email,
        'phone_number' => $request->phone_number,
        'description'  => $request->description,
        'logo_path'    => $uploaded_logo_path,
        'owner_id'     => $owner->id_owner,
        'created_by'   => $actor->id_user,
        'updated_by'   => $actor->id_user,
      ]);

      $owner->update([
        'store_id'   => $store->id_store,
        'updated_by' => $actor->id_user,
      ]);

      DB::commit();

      if ($request->boolean('create_another')) {
        return redirect()->route('dashboard.stores.create')->with('success', 'Store berhasil ditambahkan.');
      }

      return redirect()->route('dashboard.stores.index')->with('success', 'Store berhasil ditambahkan.');
    } catch (\Throwable $e) {
      DB::rollBack();

      if (
        $uploaded_logo_path &&
        ! preg_match('/^(https?:)?\/\//i', $uploaded_logo_path) &&
        ! str_starts_with($uploaded_logo_path, 'data:') &&
        Storage::disk('public')->exists($uploaded_logo_path)
      ) {
        Storage::disk('public')->delete($uploaded_logo_path);
      }

      return redirect()->route('dashboard.stores.create')->with('error', 'Gagal menambahkan store.');
    }
  }

  /**
   * Show the form for editing the specified store.
   */
  public function edit(Store $store)
  {
    Gate::authorize('edit', $store);

    /** @var User $actor */
    $actor    = Auth::user();
    $is_admin = $actor->hasRole('admin');

    $store->load([
      'owner' => function ($owner_query) {
        $owner_query->withTrashed()
          ->select(['id_owner', 'user_id', 'store_id'])
          ->with([
            'user' => function ($user_query) {
              $user_query->withTrashed()->select(['id_user', 'name', 'username', 'email']);
            },
            'store:id_store,name',
          ]);
      },
    ]);
    $store->loadCount('staffs');

    $owners = [];
    if ($is_admin) {
      $owners = Owner::query()
        ->select(['owners.id_owner', 'owners.user_id', 'owners.store_id'])
        ->join('users', 'users.id_user', '=', 'owners.user_id')
        ->whereNull('users.deleted_at')
        ->with([
          'user:id_user,name,username,email',
          'store:id_store,name',
        ])
        ->orderByRaw('owners.store_id IS NULL DESC')
        ->orderBy('users.name', 'asc')
        ->limit(20)
        ->get();

      if ($store->owner && ! $owners->contains('id_owner', $store->owner->id_owner)) {
        $owners->prepend($store->owner);
      }
    }

    return Inertia('Dashboard/Stores/edit', [
      'store'    => $store,
      'owners'   => $owners,
      'is_admin' => $is_admin,
    ]);
  }

  /**
   * Update the specified store and keep owner linkage consistent.
   */
  public function update(Request $request, Store $store)
  {
    Gate::authorize('update', $store);

    /** @var User $actor */
    $actor    = Auth::user();
    $is_admin = $actor->hasRole('admin');

    $rules = [
      'name'         => 'required|string|max:255',
      'email'        => ['required', 'email', 'max:255', Rule::unique('stores', 'email')->ignore($store->id_store, 'id_store')],
      'phone_number' => 'required|string|max:50',
      'description'  => 'required|string',
      'logo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
      'remove_logo'  => 'boolean',
    ];

    if ($is_admin) {
      $rules['owner_id'] = [
        'required',
        'string',
        Rule::exists('owners', 'id_owner')->whereNull('deleted_at'),
      ];
    }

    $validator = Validator::make($request->all(), $rules);

    if ($validator->fails()) {
      return redirect()->route('dashboard.stores.edit', $store->id_store)->withErrors($validator)->withInput();
    }

    $old_logo_path = $store->logo_path;
    $new_logo_path = null;
    $final_logo    = $old_logo_path;

    DB::beginTransaction();
    try {
      if ($request->hasFile('logo')) {
        $new_logo_path = $request->file('logo')->store('stores', 'public');
        $final_logo    = $new_logo_path;
      } elseif ($request->boolean('remove_logo')) {
        $final_logo = '';
      }

      $next_owner_id = $is_admin ? $request->owner_id : $store->owner_id;

      // Sync owner relation when admin reassigns store ownership
      if ($is_admin && $next_owner_id !== $store->owner_id) {
        Owner::where('id_owner', $store->owner_id)
          ->where('store_id', $store->id_store)
          ->update([
            'store_id'   => null,
            'updated_by' => $actor->id_user,
          ]);

        Owner::where('id_owner', $next_owner_id)->update([
          'store_id'   => $store->id_store,
          'updated_by' => $actor->id_user,
        ]);
      }

      $store->update([
        'name'         => $request->name,
        'email'        => $request->email,
        'phone_number' => $request->phone_number,
        'description'  => $request->description,
        'logo_path'    => $final_logo,
        'owner_id'     => $next_owner_id,
        'updated_by'   => $actor->id_user,
      ]);

      DB::commit();

      if (
        $old_logo_path !== $final_logo &&
        $old_logo_path &&
        ! preg_match('/^(https?:)?\/\//i', $old_logo_path) &&
        ! str_starts_with($old_logo_path, 'data:') &&
        Storage::disk('public')->exists($old_logo_path)
      ) {
        Storage::disk('public')->delete($old_logo_path);
      }

      return redirect()->route('dashboard.stores.index')->with('success', 'Data store berhasil diperbarui.');
    } catch (\Throwable $e) {
      DB::rollBack();

      if (
        $new_logo_path &&
        ! preg_match('/^(https?:)?\/\//i', $new_logo_path) &&
        ! str_starts_with($new_logo_path, 'data:') &&
        Storage::disk('public')->exists($new_logo_path)
      ) {
        Storage::disk('public')->delete($new_logo_path);
      }

      return redirect()->route('dashboard.stores.edit', $store->id_store)->with('error', 'Gagal memperbarui data store.');
    }
  }

  /**
   * Soft delete the specified store.
   */
  public function destroy(Store $store)
  {
    Gate::authorize('delete', $store);

    DB::beginTransaction();
    try {
      $store->deleted_by = Auth::id();
      $store->save();
      $store->delete();

      DB::commit();
      return redirect()->route('dashboard.stores.index')->with('success', 'Store berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.stores.index')->withErrors(['error' => 'Gagal menghapus store.']);
    }
  }

  /**
   * Soft delete multiple selected stores.
   */
  public function bulk_destroy(Request $request)
  {
    Gate::authorize('deleteAny', Store::class);

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.stores.index')->withErrors($validator);
    }

    /** @var User $actor */
    $actor = Auth::user();

    DB::beginTransaction();
    try {
      $query = Store::whereIn('id_store', $request->ids);

      if (! $actor->hasRole('admin')) {
        $owner_ids       = $actor->owners()->pluck('id_owner')->all();
        $owned_store_ids = $actor->owners()->whereNotNull('store_id')->pluck('store_id')->all();

        $query->where(function ($sub_query) use ($owner_ids, $owned_store_ids) {
          $sub_query->whereIn('owner_id', $owner_ids)
            ->orWhereIn('id_store', $owned_store_ids);
        });
      }

      $query->update([
        'deleted_at' => now(),
        'deleted_by' => Auth::id(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.stores.index')->with('success', 'Store terpilih berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.stores.index')->withErrors(['error' => 'Gagal menghapus store terpilih.']);
    }
  }

  /**
   * Permanently delete a store after detaching owner.store_id (admin only).
   */
  public function hard_destroy(Store $store)
  {
    Gate::authorize('forceDelete', $store);

    $logo_path = $store->logo_path;

    DB::beginTransaction();
    try {
      // Detach circular FK before forceDelete to avoid cascading deletes on owners
      Owner::withTrashed()
        ->where('store_id', $store->id_store)
        ->update([
          'store_id'   => null,
          'updated_by' => Auth::id(),
        ]);

      $store->forceDelete();

      DB::commit();

      if (
        $logo_path &&
        ! preg_match('/^(https?:)?\/\//i', $logo_path) &&
        ! str_starts_with($logo_path, 'data:') &&
        Storage::disk('public')->exists($logo_path)
      ) {
        Storage::disk('public')->delete($logo_path);
      }

      return redirect()->route('dashboard.stores.index')->with('success', 'Store berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.stores.index')->withErrors(['error' => 'Gagal menghapus store secara permanen.']);
    }
  }

  /**
   * Permanently delete multiple stores after detaching owner.store_id (admin only).
   */
  public function bulk_hard_destroy(Request $request)
  {
    Gate::authorize('forceDeleteAny', Store::class);

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.stores.index')->withErrors($validator);
    }

    DB::beginTransaction();
    try {
      $stores     = Store::withTrashed()->whereIn('id_store', $request->ids)->get(['id_store', 'logo_path']);
      $store_ids  = $stores->pluck('id_store')->all();
      $logo_paths = $stores->pluck('logo_path')->all();

      if (count($store_ids) > 0) {
        // Detach circular FK before forceDelete to avoid cascading deletes on owners
        Owner::withTrashed()
          ->whereIn('store_id', $store_ids)
          ->update([
            'store_id'   => null,
            'updated_by' => Auth::id(),
          ]);

        Store::withTrashed()->whereIn('id_store', $store_ids)->forceDelete();
      }

      DB::commit();

      foreach ($logo_paths as $logo_path) {
        if (
          $logo_path &&
          ! preg_match('/^(https?:)?\/\//i', $logo_path) &&
          ! str_starts_with($logo_path, 'data:') &&
          Storage::disk('public')->exists($logo_path)
        ) {
          Storage::disk('public')->delete($logo_path);
        }
      }

      return redirect()->route('dashboard.stores.index')->with('success', 'Store terpilih berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.stores.index')->withErrors(['error' => 'Gagal menghapus permanen store terpilih.']);
    }
  }
}
