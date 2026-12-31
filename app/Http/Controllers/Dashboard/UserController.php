<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UserController extends Controller
{
  /**
   * Display a listing of users (or staff-only accounts for owner role).
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', User::class);

    /** @var User $actor */
    $actor         = Auth::user();
    $is_staff_mode = ! $actor->hasPermission('users.view') && $actor->hasPermission('staff.view');
    $staff_role_id = Role::where('slug', 'staff')->value('id_role');

    $query = User::select([
      'id_user', 'role_id', 'name',
      'username', 'email', 'number_phone',
      'photo', 'provider_auth', 'created_at',
      'deleted_at', 'deleted_by',
    ])->with(['role:id_role,name,slug']);

    if ($is_staff_mode) {
      $query->where('role_id', $staff_role_id);
    } elseif ($request->filled('role_id')) {
      $query->where('role_id', $request->role_id);
    }

    // Deleted records filter (audit permission required)
    if ($actor->hasPermission('records.view_deleted')) {
      if ($request->deleted_records === 'with') {
        $query->withTrashed();
      } elseif ($request->deleted_records === 'only') {
        $query->onlyTrashed();
      }
    }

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

    if ($request->filled('date_from')) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->filled('date_to')) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    $sort_key       = ($request->sort ?? 'name');
    $sort_direction = strtolower(($request->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';
    $allowed_sorts  = ['name', 'username', 'email', 'number_phone', 'provider_auth', 'created_at', 'deleted_at'];

    if (in_array($sort_key, $allowed_sorts, true)) {
      $query->orderBy($sort_key, $sort_direction);
    } else {
      $query->orderBy('name', 'asc');
    }

    $per_page = (int) ($request->per_page ?? 10);
    $users    = $query->paginate($per_page)->withQueryString();

    $role_query = Role::select(['id_role', 'name', 'slug'])->orderBy('name', 'asc');
    if ($is_staff_mode) {
      $role_query->where('slug', 'staff');
    }

    return Inertia('Dashboard/Users/index', [
      'users'         => $users,
      'roles'         => $role_query->get(),
      'is_staff_mode' => $is_staff_mode,
      'filters'       => $request->only(['search', 'role_id', 'sort', 'direction', 'per_page', 'date_from', 'date_to', 'deleted_records']),
    ]);
  }

  /**
   * Display the specified resource.
   */
  public function show(User $user)
  {
    Gate::authorize('show', $user);
  }

  /**
   * Show the form for creating a new user.
   */
  public function create()
  {
    Gate::authorize('create', User::class);

    /** @var User $actor */
    $actor         = Auth::user();
    $is_staff_mode = ! $actor->hasPermission('users.view') && $actor->hasPermission('staff.view');

    $role_query = Role::select(['id_role', 'name', 'slug'])->orderBy('name', 'asc');
    if ($is_staff_mode) {
      $role_query->where('slug', 'staff');
    }

    return Inertia('Dashboard/Users/add', [
      'roles'         => $role_query->get(),
      'is_staff_mode' => $is_staff_mode,
    ]);
  }

  /**
   * Store a newly created user in storage.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', User::class);

    /** @var User $actor */
    $actor         = Auth::user();
    $is_staff_mode = ! $actor->hasPermission('users.view') && $actor->hasPermission('staff.view');

    $payload                 = $request->all();
    $payload['number_phone'] = $request->input('number_phone', $request->input('phone'));
    $payload['username']     = Str::slug(($request->input('username') ?: $request->input('name')), '_');

    $validator = Validator::make($payload, [
      'name'         => 'required|string|max:255',
      'username'     => 'required|string|max:255|unique:users,username',
      'email'        => 'required|email|max:255|unique:users,email',
      'number_phone' => 'nullable|string|min:10|max:20',
      'role_id'      => 'nullable|string|exists:roles,id_role',
      'photo'        => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.users.create')->withErrors($validator)->withInput();
    }

    // Resolve target role_id based on actor scope
    if ($is_staff_mode) {
      $resolved_role_id = Role::where('slug', 'staff')->value('id_role');
    } else {
      $resolved_role_id = $request->filled('role_id')
        ? $request->role_id
        : Role::where('slug', 'customer')->value('id_role');
    }

    $photo_path = null;

    DB::beginTransaction();
    try {
      if ($request->hasFile('photo')) {
        $photo_path = $request->file('photo')->store('users', 'public');
      }

      $created_user = User::create([
        'id_user'       => strtotime(now()) . uniqid(),
        'role_id'       => $resolved_role_id,
        'name'          => $request->name,
        'username'      => $payload['username'],
        'email'         => $request->email,
        'number_phone'  => $payload['number_phone'],
        'photo'         => $photo_path,
        'password'      => Hash::make(env('NEW_USER_PASSWORD', 'passworduser')),
        'provider_auth' => 'email',
        'created_by'    => Auth::id(),
        'updated_by'    => Auth::id(),
      ]);

      $owner_role_id = Role::where('slug', 'owner')->value('id_role');
      if ($owner_role_id) {
        if ($resolved_role_id === $owner_role_id) {
          $owner = Owner::withTrashed()->where('user_id', $created_user->id_user)->first();

          if ($owner) {
            if ($owner->trashed()) {
              $owner->restore();
              $owner->update([
                'deleted_by' => null,
                'updated_by' => Auth::id(),
              ]);
            }
          } else {
            Owner::create([
              'id_owner'   => Str::uuid7()->toString(),
              'user_id'    => $created_user->id_user,
              'store_id'   => null,
              'created_by' => Auth::id(),
              'updated_by' => Auth::id(),
            ]);
          }
        } else {
          // Only soft-delete owner records not referenced by any store to protect FK integrity
          $owner_ids = Owner::where('user_id', $created_user->id_user)
            ->whereNotExists(function ($sub_query) {
              $sub_query->select(DB::raw(1))
                ->from('stores')
                ->whereColumn('stores.owner_id', 'owners.id_owner');
            })
            ->pluck('id_owner')
            ->all();

          if (count($owner_ids) > 0) {
            Owner::whereIn('id_owner', $owner_ids)->update([
              'deleted_at' => now(),
              'deleted_by' => Auth::id(),
              'updated_by' => Auth::id(),
            ]);
          }
        }
      }

      DB::commit();

      if ($request->boolean('create_another')) {
        return redirect()->route('dashboard.users.create')->with('success', 'User berhasil ditambahkan.');
      }

      return redirect()->route('dashboard.users.index')->with('success', 'User berhasil ditambahkan.');
    } catch (\Throwable $e) {
      DB::rollBack();
      if (
        $photo_path &&
        ! str_starts_with($photo_path, 'http://') &&
        ! str_starts_with($photo_path, 'https://') &&
        ! str_starts_with($photo_path, '/') &&
        Storage::disk('public')->exists($photo_path)
      ) {
        Storage::disk('public')->delete($photo_path);
      }

      return redirect()->route('dashboard.users.create')->with('error', 'Gagal menambahkan user.');
    }
  }

  /**
   * Show the form for editing the specified user.
   */
  public function edit(User $user)
  {
    Gate::authorize('edit', $user);

    /** @var User $actor */
    $actor         = Auth::user();
    $is_staff_mode = ! $actor->hasPermission('users.view') && $actor->hasPermission('staff.view');

    $user->load('role:id_role,name,slug');

    $role_query = Role::select(['id_role', 'name', 'slug'])->orderBy('name', 'asc');
    if ($is_staff_mode) {
      $role_query->where('slug', 'staff');
    }

    return Inertia('Dashboard/Users/edit', [
      'user'          => $user,
      'roles'         => $role_query->get(),
      'is_staff_mode' => $is_staff_mode,
    ]);
  }

  /**
   * Update the specified user in storage.
   */
  public function update(Request $request, User $user)
  {
    Gate::authorize('update', $user);

    /** @var User $actor */
    $actor = Auth::user();

    $is_staff_mode           = ! $actor->hasPermission('users.view') && $actor->hasPermission('staff.view');
    $payload                 = $request->all();
    $payload['number_phone'] = $request->input('number_phone', $request->input('phone'));
    $payload['username']     = Str::slug(($request->input('username') ?: $user->username), '_');

    $validator = Validator::make($payload, [
      'name'         => 'required|string|max:255',
      'username'     => 'required|string|max:255|unique:users,username,' . $user->id_user . ',id_user',
      'email'        => 'required|email|max:255|unique:users,email,' . $user->id_user . ',id_user',
      'number_phone' => 'nullable|string|min:10|max:20',
      'role_id'      => 'nullable|string|exists:roles,id_role',
      'photo'        => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.users.edit', $user->username)->withErrors($validator)->withInput();
    }

    // Enforce role lock when managed by owner (staff-only mode)
    $resolved_role_id = $user->role_id;
    if ($is_staff_mode) {
      $resolved_role_id = Role::where('slug', 'staff')->value('id_role');
    } elseif ($request->filled('role_id')) {
      $resolved_role_id = $request->role_id;
    }

    $old_photo_path = $user->photo;
    $new_photo_path = null;

    DB::beginTransaction();
    try {
      $photo_path = $old_photo_path;
      if ($request->hasFile('photo')) {
        $new_photo_path = $request->file('photo')->store('users', 'public');
        $photo_path     = $new_photo_path;
      }

      $user->update([
        'role_id'      => $resolved_role_id,
        'name'         => $request->name,
        'username'     => $payload['username'],
        'email'        => $request->email,
        'number_phone' => $payload['number_phone'],
        'photo'        => $photo_path,
        'updated_by'   => Auth::id(),
      ]);

      $owner_role_id = Role::where('slug', 'owner')->value('id_role');
      if ($owner_role_id) {
        if ($resolved_role_id === $owner_role_id) {
          $owner = Owner::withTrashed()->where('user_id', $user->id_user)->first();

          if ($owner) {
            if ($owner->trashed()) {
              $owner->restore();
              $owner->update([
                'deleted_by' => null,
                'updated_by' => Auth::id(),
              ]);
            }
          } else {
            Owner::create([
              'id_owner'   => Str::uuid7()->toString(),
              'user_id'    => $user->id_user,
              'store_id'   => null,
              'created_by' => Auth::id(),
              'updated_by' => Auth::id(),
            ]);
          }
        } else {
          // Only soft-delete owner records not referenced by any store to protect FK integrity
          $owner_ids = Owner::where('user_id', $user->id_user)
            ->whereNotExists(function ($sub_query) {
              $sub_query->select(DB::raw(1))
                ->from('stores')
                ->whereColumn('stores.owner_id', 'owners.id_owner');
            })
            ->pluck('id_owner')
            ->all();

          if (count($owner_ids) > 0) {
            Owner::whereIn('id_owner', $owner_ids)->update([
              'deleted_at' => now(),
              'deleted_by' => Auth::id(),
              'updated_by' => Auth::id(),
            ]);
          }
        }
      }

      DB::commit();

      if (
        $new_photo_path !== null &&
        $old_photo_path &&
        ! str_starts_with($old_photo_path, 'http://') &&
        ! str_starts_with($old_photo_path, 'https://') &&
        ! str_starts_with($old_photo_path, '/') &&
        Storage::disk('public')->exists($old_photo_path)
      ) {
        Storage::disk('public')->delete($old_photo_path);
      }

      return redirect()->route('dashboard.users.index')->with('success', 'User berhasil diperbarui.');
    } catch (\Throwable $e) {
      DB::rollBack();
      if (
        $new_photo_path &&
        ! str_starts_with($new_photo_path, 'http://') &&
        ! str_starts_with($new_photo_path, 'https://') &&
        ! str_starts_with($new_photo_path, '/') &&
        Storage::disk('public')->exists($new_photo_path)
      ) {
        Storage::disk('public')->delete($new_photo_path);
      }

      return redirect()->route('dashboard.users.edit', $user->username)->with('error', 'Gagal memperbarui user.');
    }
  }

  /**
   * Soft delete the specified user.
   */
  public function destroy(User $user)
  {
    /** @var User $actor */
    $actor = Auth::user();

    if ($user->id_user === $actor->id_user) {
      return redirect()->route('dashboard.users.index')->with('error', 'Anda tidak dapat menghapus akun sendiri.');
    }

    Gate::authorize('delete', $user);

    DB::beginTransaction();
    try {
      $user->deleted_by = Auth::id();
      $user->save();
      $user->delete();

      DB::commit();
      return redirect()->route('dashboard.users.index')->with('success', 'User berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal menghapus user.']);
    }
  }

  /**
   * Soft delete multiple selected users.
   */
  public function bulk_destroy(Request $request)
  {
    Gate::authorize('deleteAny', User::class);

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.users.index')->withErrors($validator);
    }

    /** @var User $actor */
    $actor         = Auth::user();
    $is_staff_mode = ! $actor->hasPermission('users.view') && $actor->hasPermission('staff.view');
    $staff_role_id = Role::where('slug', 'staff')->value('id_role');

    DB::beginTransaction();
    try {
      $query = User::where(function ($sub_query) use ($request) {
        $sub_query->whereIn('id_user', $request->ids)
          ->orWhereIn('username', $request->ids);
      })->where('id_user', '!=', $actor->id_user);

      if ($is_staff_mode) {
        $query->where('role_id', $staff_role_id);
      }

      $query->update([
        'deleted_at' => now(),
        'deleted_by' => Auth::id(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.users.index')->with('success', 'User terpilih berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal menghapus user terpilih.']);
    }
  }

  /**
   * Permanently delete a user account (requires users.hard_delete permission).
   */
  public function hard_destroy(User $user)
  {
    /** @var User $actor */
    $actor = Auth::user();

    if ($user->id_user === $actor->id_user) {
      return redirect()->route('dashboard.users.index')->with('error', 'Anda tidak dapat menghapus permanen akun sendiri.');
    }

    Gate::authorize('forceDelete', $user);

    $photo_path = $user->photo;

    DB::beginTransaction();
    try {
      $user->forceDelete();
      DB::commit();

      if (
        $photo_path &&
        ! str_starts_with($photo_path, 'http://') &&
        ! str_starts_with($photo_path, 'https://') &&
        ! str_starts_with($photo_path, '/') &&
        Storage::disk('public')->exists($photo_path)
      ) {
        Storage::disk('public')->delete($photo_path);
      }

      return redirect()->route('dashboard.users.index')->with('success', 'User berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal menghapus user secara permanen.']);
    }
  }

  /**
   * Permanently delete multiple user accounts (requires users.hard_delete permission).
   */
  public function bulk_hard_destroy(Request $request)
  {
    Gate::authorize('forceDeleteAny', User::class);

    /** @var User $actor */
    $actor = Auth::user();

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.users.index')->withErrors($validator);
    }

    DB::beginTransaction();
    try {
      $targets = User::withTrashed()
        ->where(function ($sub_query) use ($request) {
          $sub_query->whereIn('id_user', $request->ids)
            ->orWhereIn('username', $request->ids);
        })
        ->where('id_user', '!=', $actor->id_user)
        ->get();

      $photo_paths = $targets->pluck('photo')->filter()->all();
      $target_ids  = $targets->pluck('id_user')->all();

      if (! empty($target_ids)) {
        User::withTrashed()->whereIn('id_user', $target_ids)->forceDelete();
      }

      DB::commit();

      foreach ($photo_paths as $photo_path) {
        if (
          $photo_path &&
          ! str_starts_with($photo_path, 'http://') &&
          ! str_starts_with($photo_path, 'https://') &&
          ! str_starts_with($photo_path, '/') &&
          Storage::disk('public')->exists($photo_path)
        ) {
          Storage::disk('public')->delete($photo_path);
        }
      }

      return redirect()->route('dashboard.users.index')->with('success', 'User terpilih berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal menghapus permanen user terpilih.']);
    }
  }

  /**
   * Reset password for a single user.
   */
  public function resetPassword(User $user)
  {
    Gate::authorize('resetPassword', User::class);

    DB::beginTransaction();
    try {
      $user->password   = Hash::make(env('RESET_PASSWORD', 'passwordglobal'));
      $user->updated_by = Auth::id();
      $user->save();

      DB::commit();
      return redirect()->route('dashboard.users.index')->with('success', 'Password berhasil direset.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal reset password.']);
    }
  }

  /**
   * Bulk reset password for multiple users.
   */
  public function bulkResetPassword(Request $request)
  {
    Gate::authorize('resetPassword', User::class);

    $validator = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validator->fails()) {
      return redirect()->route('dashboard.users.index')->withErrors($validator);
    }

    DB::beginTransaction();
    try {
      User::where(function ($sub_query) use ($request) {
        $sub_query->whereIn('id_user', $request->ids)
          ->orWhereIn('username', $request->ids);
      })->update([
        'password'   => Hash::make(env('RESET_PASSWORD', 'passwordglobal')),
        'updated_by' => Auth::id(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.users.index')->with('success', 'Password user terpilih berhasil direset.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal reset password user terpilih.']);
    }
  }
}
