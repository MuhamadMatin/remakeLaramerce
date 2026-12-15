<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Staff;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class StaffController extends Controller
{
  /**
   * Display a listing of staff store assignments.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', Staff::class);

    /** @var User $actor */
    $actor           = Auth::user();
    $is_admin        = $actor->hasRole('admin');
    $owned_store_ids = $is_admin ? [] : $actor->owners()->pluck('store_id')->all();

    $query = Staff::select([
      'id_staff', 'user_id', 'store_id',
      'is_active', 'created_at', 'deleted_at', 'deleted_by',
    ])->with([
      'user:id_user,name,username,email,role_id',
      'store:id_store,name',
    ]);

    if (! $is_admin) {
      $query->whereIn('store_id', $owned_store_ids);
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
        $sub_query->whereHas('user', function ($user_query) use ($search_term) {
          if (strlen($search_term) >= 3) {
            $user_query->whereFullText(['name', 'username', 'email', 'number_phone'], $search_term);
          } else {
            $user_query->where('name', 'like', "{$search_term}%")
              ->orWhere('username', 'like', "{$search_term}%")
              ->orWhere('email', 'like', "{$search_term}%")
              ->orWhere('number_phone', 'like', "{$search_term}%");
          }
        })->orWhereHas('store', function ($store_query) use ($search_term) {
          if (strlen($search_term) >= 3) {
            $store_query->whereFullText('name', $search_term);
          } else {
            $store_query->where('name', 'like', "{$search_term}%");
          }
        });
      });
    }

    // Relation & status filters
    if ($request->filled('store_id')) {
      $query->where('store_id', $request->store_id);
    }

    if ($request->filled('is_active')) {
      $query->where('is_active', $request->boolean('is_active'));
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
    $direct_sorts   = ['is_active', 'created_at', 'deleted_at'];

    if (in_array($sort_key, $direct_sorts, true)) {
      $query->orderBy($sort_key, $sort_direction);
    } elseif ($sort_key === 'user') {
      $query->orderBy(
        User::select('name')->whereColumn('users.id_user', 'staffs.user_id')->limit(1),
        $sort_direction
      );
    } elseif ($sort_key === 'username') {
      $query->orderBy(
        User::select('username')->whereColumn('users.id_user', 'staffs.user_id')->limit(1),
        $sort_direction
      );
    } elseif ($sort_key === 'email') {
      $query->orderBy(
        User::select('email')->whereColumn('users.id_user', 'staffs.user_id')->limit(1),
        $sort_direction
      );
    } elseif ($sort_key === 'store') {
      $query->orderBy(
        Store::select('name')->whereColumn('stores.id_store', 'staffs.store_id')->limit(1),
        $sort_direction
      );
    } else {
      $query->orderBy('created_at', 'desc');
    }

    $per_page = (int) ($request->per_page ?? 10);
    $staffs   = $query->paginate($per_page)->withQueryString();

    $store_query = Store::select(['id_store', 'name'])->orderBy('name', 'asc');
    if (! $is_admin) {
      $store_query->whereIn('id_store', $owned_store_ids);
    }

    $default_filters = [
      'search'          => '',
      'store_id'        => '',
      'is_active'       => '',
      'sort'            => $request->sort ?? '',
      'direction'       => $request->direction ?? '',
      'per_page'        => $request->per_page ?? '',
      'date_from'       => '',
      'date_to'         => '',
      'deleted_records' => '',
    ];

    return Inertia('Dashboard/Staff/index', [
      'staffs'   => $staffs,
      'stores'   => $store_query->get(),
      'is_admin' => $is_admin,
      'filters'  => array_merge($default_filters, $request->only(array_keys($default_filters))),
    ]);
  }

  /**
   * Show the form for assigning an existing user as store staff.
   */
  public function create()
  {
    Gate::authorize('create', Staff::class);

    /** @var User $actor */
    $actor    = Auth::user();
    $is_admin = $actor->hasRole('admin');

    $eligible_role_ids = Role::whereIn('slug', ['staff', 'customer'])->pluck('id_role')->all();

    $users = User::select(['id_user', 'name', 'username', 'email', 'role_id'])
      ->with('role:id_role,name,slug')
      ->whereIn('role_id', $eligible_role_ids)
      ->orderBy('name', 'asc')
      ->get();

    $store_query = Store::select(['id_store', 'name'])->orderBy('name', 'asc');
    if (! $is_admin) {
      $store_query->whereIn('id_store', $actor->owners()->pluck('store_id')->all());
    }

    return Inertia('Dashboard/Staff/add', [
      'users'    => $users,
      'stores'   => $store_query->get(),
      'is_admin' => $is_admin,
    ]);
  }

  /**
   * Store a newly created staff assignment and align the user's role to staff.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Staff::class);

    /** @var User $actor */
    $actor           = Auth::user();
    $is_admin        = $actor->hasRole('admin');
    $owned_store_ids = $is_admin ? [] : $actor->owners()->pluck('store_id')->all();

    $validator = Validator::make($request->all(), [
      'user_id'   => 'required|string|exists:users,id_user',
      'store_id'  => 'required|string|exists:stores,id_store',
      'is_active' => 'boolean',
    ]);

    $target_user = $request->filled('user_id')
      ? User::with('role:id_role,slug')->find($request->user_id)
      : null;

    if ($target_user && $target_user->hasRole(['admin', 'owner'])) {
      $validator->after(function ($validator_instance) {
        $validator_instance->errors()->add('user_id', 'User dengan role Admin atau Owner tidak dapat dijadikan Staff.');
      });
    }

    if (! $is_admin && $request->filled('store_id') && ! in_array($request->store_id, $owned_store_ids, true)) {
      $validator->after(function ($validator_instance) {
        $validator_instance->errors()->add('store_id', 'Store yang dipilih bukan milik akun Anda.');
      });
    }

    if (
      $request->filled('user_id') &&
      $request->filled('store_id') &&
      Staff::where('user_id', $request->user_id)->where('store_id', $request->store_id)->exists()
    ) {
      $validator->after(function ($validator_instance) {
        $validator_instance->errors()->add('user_id', 'User tersebut sudah terdaftar sebagai staff di store ini.');
      });
    }

    if ($validator->fails()) {
      return redirect()->route('dashboard.staff.create')->withErrors($validator)->withInput();
    }

    $staff_role_id = Role::where('slug', 'staff')->value('id_role');

    DB::beginTransaction();
    try {
      $existing_trashed = Staff::onlyTrashed()
        ->where('user_id', $request->user_id)
        ->where('store_id', $request->store_id)
        ->first();

      if ($existing_trashed) {
        $existing_trashed->restore();
        $existing_trashed->update([
          'is_active'  => $request->boolean('is_active', true),
          'deleted_by' => null,
          'updated_by' => Auth::id(),
        ]);
      } else {
        Staff::create([
          'id_staff'   => strtotime(now()) . uniqid(),
          'user_id'    => $request->user_id,
          'store_id'   => $request->store_id,
          'is_active'  => $request->boolean('is_active', true),
          'created_by' => Auth::id(),
          'updated_by' => Auth::id(),
        ]);
      }

      if ($target_user && $staff_role_id && $target_user->role_id !== $staff_role_id) {
        $target_user->update([
          'role_id'    => $staff_role_id,
          'updated_by' => Auth::id(),
        ]);
      }

      DB::commit();

      if ($request->boolean('create_another')) {
        return redirect()->route('dashboard.staff.create')->with('success', 'Staff berhasil ditambahkan.');
      }

      return redirect()->route('dashboard.staff.index')->with('success', 'Staff berhasil ditambahkan.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.staff.create')->with('error', 'Gagal menambahkan staff.');
    }
  }

  /**
   * Show the form for editing the specified staff assignment.
   */
  public function edit(Staff $staff)
  {
    Gate::authorize('edit', $staff);

    /** @var User $actor */
    $actor    = Auth::user();
    $is_admin = $actor->hasRole('admin');

    $staff->load(['user.role:id_role,name,slug', 'store:id_store,name']);

    $eligible_role_ids = Role::whereIn('slug', ['staff', 'customer'])->pluck('id_role')->all();

    $users = User::select(['id_user', 'name', 'username', 'email', 'role_id'])
      ->with('role:id_role,name,slug')
      ->where(function ($query) use ($eligible_role_ids, $staff) {
        $query->whereIn('role_id', $eligible_role_ids)
          ->orWhere('id_user', $staff->user_id);
      })
      ->orderBy('name', 'asc')
      ->get();

    $store_query = Store::select(['id_store', 'name'])->orderBy('name', 'asc');
    if (! $is_admin) {
      $store_query->whereIn('id_store', $actor->owners()->pluck('store_id')->all());
    }

    return Inertia('Dashboard/Staff/edit', [
      'staff'    => $staff,
      'users'    => $users,
      'stores'   => $store_query->get(),
      'is_admin' => $is_admin,
    ]);
  }

  /**
   * Update the specified staff assignment in storage.
   */
  public function update(Request $request, Staff $staff)
  {
    Gate::authorize('update', $staff);

    /** @var User $actor */
    $actor           = Auth::user();
    $is_admin        = $actor->hasRole('admin');
    $owned_store_ids = $is_admin ? [] : $actor->owners()->pluck('store_id')->all();

    $validator = Validator::make($request->all(), [
      'user_id'   => 'required|string|exists:users,id_user',
      'store_id'  => 'required|string|exists:stores,id_store',
      'is_active' => 'boolean',
    ]);

    $target_user = $request->filled('user_id')
      ? User::with('role:id_role,slug')->find($request->user_id)
      : null;

    if ($target_user && $target_user->hasRole(['admin', 'owner'])) {
      $validator->after(function ($validator_instance) {
        $validator_instance->errors()->add('user_id', 'User dengan role Admin atau Owner tidak dapat dijadikan Staff.');
      });
    }

    if (! $is_admin && $request->filled('store_id') && ! in_array($request->store_id, $owned_store_ids, true)) {
      $validator->after(function ($validator_instance) {
        $validator_instance->errors()->add('store_id', 'Store yang dipilih bukan milik akun Anda.');
      });
    }

    if (
      $request->filled('user_id') &&
      $request->filled('store_id') &&
      Staff::where('user_id', $request->user_id)
      ->where('store_id', $request->store_id)
      ->where('id_staff', '!=', $staff->id_staff)->exists()
    ) {
      $validator->after(function ($validator_instance) {
        $validator_instance->errors()->add('user_id', 'User tersebut sudah terdaftar sebagai staff di store ini.');
      });
    }

    if ($validator->fails()) {
      return redirect()->route('dashboard.staff.edit', $staff->id_staff)->withErrors($validator)->withInput();
    }

    $staff_role_id = Role::where('slug', 'staff')->value('id_role');

    DB::beginTransaction();
    try {
      Staff::onlyTrashed()
        ->where('user_id', $request->user_id)
        ->where('store_id', $request->store_id)
        ->where('id_staff', '!=', $staff->id_staff)
        ->forceDelete();

      $staff->update([
        'user_id'    => $request->user_id,
        'store_id'   => $request->store_id,
        'is_active'  => $request->boolean('is_active', true),
        'updated_by' => Auth::id(),
      ]);

      if ($target_user && $staff_role_id && $target_user->role_id !== $staff_role_id) {
        $target_user->update([
          'role_id'    => $staff_role_id,
          'updated_by' => Auth::id(),
        ]);
      }

      DB::commit();
      return redirect()->route('dashboard.staff.index')->with('success', 'Data staff berhasil diperbarui.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.staff.edit', $staff->id_staff)->with('error', 'Gagal memperbarui data staff.');
    }
  }

  /**
   * Soft delete the specified staff assignment.
   */
  public function destroy(Staff $staff)
  {
    Gate::authorize('delete', $staff);

    DB::beginTransaction();
    try {
      $staff->deleted_by = Auth::id();
      $staff->save();
      $staff->delete();

      DB::commit();
      return redirect()->route('dashboard.staff.index')->with('success', 'Data staff berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.staff.index')->withErrors(['error' => 'Gagal menghapus data staff.']);
    }
  }

  /**
   * Soft delete multiple selected staff assignments.
   */
  public function bulk_destroy(Request $request)
  {
    Gate::authorize('deleteAny', Staff::class);

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.staff.index')->withErrors($validator);
    }

    /** @var User $actor */
    $actor = Auth::user();

    DB::beginTransaction();
    try {
      $query = Staff::whereIn('id_staff', $request->ids);

      if (! $actor->hasRole('admin')) {
        $query->whereIn('store_id', $actor->owners()->pluck('store_id')->all());
      }

      $query->update([
        'deleted_at' => now(),
        'deleted_by' => Auth::id(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.staff.index')->with('success', 'Data staff terpilih berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.staff.index')->withErrors(['error' => 'Gagal menghapus data staff terpilih.']);
    }
  }

  /**
   * Permanently delete a staff assignment (admin only).
   */
  public function hard_destroy(Staff $staff)
  {
    Gate::authorize('forceDelete', $staff);

    DB::beginTransaction();
    try {
      $staff->forceDelete();
      DB::commit();

      return redirect()->route('dashboard.staff.index')->with('success', 'Data staff berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.staff.index')->withErrors(['error' => 'Gagal menghapus data staff secara permanen.']);
    }
  }

  /**
   * Permanently delete multiple staff assignments (admin only).
   */
  public function bulk_hard_destroy(Request $request)
  {
    Gate::authorize('forceDeleteAny', Staff::class);

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.staff.index')->withErrors($validator);
    }

    DB::beginTransaction();
    try {
      Staff::withTrashed()->whereIn('id_staff', $request->ids)->forceDelete();
      DB::commit();

      return redirect()->route('dashboard.staff.index')->with('success', 'Data staff terpilih berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.staff.index')->withErrors(['error' => 'Gagal menghapus permanen data staff terpilih.']);
    }
  }
}
