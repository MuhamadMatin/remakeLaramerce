<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RoleController extends Controller
{
  /**
   * Display a listing of roles.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', Role::class);

    $query = Role::select([
      'id_role', 'name', 'slug',
      'description', 'is_system', 'created_at',
      'deleted_at', 'deleted_by',
    ])->withCount(['users', 'role_permissions as permissions_count']);

    if ($request->filled('search')) {
      $search_term = trim($request->search);

      if (strlen($search_term) >= 3) {
        $query->whereFullText(['name', 'slug', 'description'], $search_term);
      } else {
        $query->where(function ($sub_query) use ($search_term) {
          $sub_query->where('name', 'like', "{$search_term}%")
            ->orWhere('slug', 'like', "{$search_term}%")
            ->orWhere('description', 'like', "{$search_term}%");
        });
      }
    }

    if ($request->filled('date_from')) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->filled('date_to')) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    $sort_key       = $request->sort ?? 'name';
    $sort_direction = strtolower(($request->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';
    $allowed_sorts  = ['name', 'slug', 'is_system', 'users_count', 'permissions_count', 'created_at'];

    if (in_array($sort_key, $allowed_sorts, true)) {
      $query->orderBy($sort_key, $sort_direction);
    } else {
      $query->orderBy('name', 'asc');
    }

    $per_page = (int) ($request->per_page ?? 10);
    $roles    = $query->paginate($per_page)->withQueryString();

    $payload = [
      'roles'   => $roles,
      'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'date_from', 'date_to']),
    ];

    if ($request->expectsJson()) {
      return response()->json($payload);
    }

    return Inertia('Dashboard/Roles/index', $payload);
  }

  /**
   * Show the form for creating a new role.
   */
  public function create(Request $request)
  {
    Gate::authorize('create', Role::class);

    $permissions = Permission::select(['id_permission', 'name', 'slug', 'module', 'description',
    ])->orderBy('module', 'asc')->orderBy('slug', 'asc')->get();

    $payload = [
      'permissions'         => $permissions,
      'grouped_permissions' => $permissions->groupBy('module'),
    ];

    if ($request->expectsJson()) {
      return response()->json($payload);
    }

    return Inertia('Dashboard/Roles/add', $payload);
  }

  /**
   * Store a newly created role and synchronize its permissions.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Role::class);

    $normalized_slug = Str::slug(($request->slug ?: $request->name), '_');
    $payload         = $request->all();
    $payload['slug'] = $normalized_slug;

    $validator = Validator::make($payload, [
      'name'        => 'required|string|max:255',
      'slug'        => 'required|string|max:100|unique:roles,slug',
      'description' => 'nullable|string',
      'permissions' => 'sometimes|array',
    ]);

    if ($validator->fails()) {
      if ($request->expectsJson()) {
        return response()->json(['errors' => $validator->errors()], 422);
      }
      return redirect()->route('dashboard.roles.create')->withErrors($validator)->withInput();
    }

    $raw_permissions = $request->input('permissions', []);
    $permission_ids  = [];
    if (is_array($raw_permissions)) {
      foreach ($raw_permissions as $item) {
        $permission_id = is_array($item)
          ? ($item['permission_id'] ?? $item['id_permission'] ?? '')
          : $item;

        if ($permission_id !== '' && ! in_array($permission_id, $permission_ids, true)) {
          $permission_ids[] = $permission_id;
        }
      }
    }

    $valid_permission_ids = Permission::whereIn('id_permission', $permission_ids)
      ->pluck('id_permission')
      ->all();

    DB::beginTransaction();
    try {
      $actor_id = Auth::id() ?? 'system';

      $role = Role::create([
        'id_role'     => strtotime(now()) . uniqid(),
        'name'        => $request->name,
        'slug'        => $normalized_slug,
        'description' => $request->description,
        'is_system'   => false,
        'created_by'  => Auth::id(),
        'updated_by'  => Auth::id(),
      ]);

      foreach ($valid_permission_ids as $permission_id) {
        $role->role_permissions()->create([
          'id_role_permission' => strtotime(now()) . uniqid(),
          'permission_id'      => $permission_id,
          'created_by'         => $actor_id,
          'updated_by'         => $actor_id,
        ]);
      }

      DB::commit();
    } catch (\Throwable $e) {
      DB::rollBack();

      if ($request->expectsJson()) {
        return response()->json(['message' => 'Gagal menambahkan role.'], 500);
      }

      return redirect()->route('dashboard.roles.create')->with('error', 'Gagal menambahkan role.');
    }

    if ($request->expectsJson()) {
      return response()->json(['message' => 'Role berhasil ditambahkan.', 'role' => $role->load('role_permissions.permission')], 201);
    }

    if ($request->boolean('create_another')) {
      return redirect()->route('dashboard.roles.create')->with('success', 'Role berhasil ditambahkan.');
    }

    return redirect()->route('dashboard.roles.index')->with('success', 'Role berhasil ditambahkan.');
  }

  /**
   * Show the form for editing the specified role.
   */
  public function edit(Request $request, Role $role)
  {
    Gate::authorize('edit', $role);

    $role->load('role_permissions.permission');

    $permissions = Permission::select([
      'id_permission', 'name', 'slug',
      'module', 'description',
    ])->orderBy('module', 'asc')->orderBy('slug', 'asc')->get();

    $selected_permission_ids = $role->role_permissions->pluck('permission_id')->values()->all();

    $payload = [
      'role'                    => $role,
      'permissions'             => $permissions,
      'grouped_permissions'     => $permissions->groupBy('module'),
      'selected_permission_ids' => $selected_permission_ids,
    ];

    if ($request->expectsJson()) {
      return response()->json($payload);
    }

    return Inertia('Dashboard/Roles/edit', $payload);
  }

  /**
   * Update the specified role and its permission matrix.
   */
  public function update(Request $request, Role $role)
  {
    Gate::authorize('update', $role);

    $normalized_slug = $role->is_system ? $role->slug
      : Str::slug(($request->slug ?: $request->name), '_');

    $payload         = $request->all();
    $payload['slug'] = $normalized_slug;

    $validator = Validator::make($payload, [
      'name'        => 'required|string|max:255',
      'slug'        => 'required|string|max:100|unique:roles,slug,' . $role->id_role . ',id_role',
      'description' => 'nullable|string',
      'permissions' => 'sometimes|array',
    ]);

    if ($validator->fails()) {
      if ($request->expectsJson()) {
        return response()->json(['errors' => $validator->errors()], 422);
      }
      return redirect()->route('dashboard.roles.edit', $role->slug)->withErrors($validator)->withInput();
    }

    $raw_permissions = $request->input('permissions', []);
    $permission_ids  = [];
    if (is_array($raw_permissions)) {
      foreach ($raw_permissions as $item) {
        $permission_id = is_array($item)
          ? ($item['permission_id'] ?? $item['id_permission'] ?? '')
          : $item;

        if ($permission_id !== '' && ! in_array($permission_id, $permission_ids, true)) {
          $permission_ids[] = $permission_id;
        }
      }
    }

    DB::beginTransaction();
    try {
      $role->update([
        'name'        => $request->name,
        'slug'        => $normalized_slug,
        'description' => $request->description,
        'updated_by'  => Auth::id(),
      ]);

      if ($request->has('permissions')) {
        $valid_permission_ids = Permission::whereIn('id_permission', $permission_ids)
          ->pluck('id_permission')
          ->all();

        if ($role->slug === 'admin') {
          $required_ids = Permission::whereIn('slug', [
            'roles.view',
            'roles.update',
            'permissions.view',
            'permissions.update',
          ])->pluck('id_permission')->all();

          foreach ($required_ids as $required_id) {
            if (! in_array($required_id, $valid_permission_ids, true)) {
              $valid_permission_ids[] = $required_id;
            }
          }
        }

        $actor_id = Auth::id() ?? 'system';

        $role->role_permissions()
          ->whereNotIn('permission_id', $valid_permission_ids)
          ->delete();

        foreach ($valid_permission_ids as $permission_id) {
          if (! $role->role_permissions()->where('permission_id', $permission_id)->exists()) {
            $role->role_permissions()->create([
              'id_role_permission' => strtotime(now()) . uniqid(),
              'permission_id'      => $permission_id,
              'created_by'         => $actor_id,
              'updated_by'         => $actor_id,
            ]);
          }
        }
      }

      DB::commit();
    } catch (\Throwable $e) {
      DB::rollBack();

      if ($request->expectsJson()) {
        return response()->json(['message' => 'Gagal memperbarui role.'], 500);
      }

      return redirect()->route('dashboard.roles.edit', $role->slug)->with('error', 'Gagal memperbarui role.');
    }

    if ($request->expectsJson()) {
      return response()->json(['message' => 'Role berhasil diperbarui.', 'role' => $role->fresh('role_permissions.permission')]);
    }

    return redirect()->route('dashboard.roles.index')->with('success', 'Role berhasil diperbarui.');
  }

  /**
   * Soft delete the specified non-system role when unused.
   */
  public function delete(Request $request, Role $role)
  {
    if ($role->is_system) {
      if ($request->expectsJson()) {
        return response()->json(['message' => 'System role tidak dapat dihapus.'], 422);
      }
      return redirect()->route('dashboard.roles.index')->with('error', 'System role tidak dapat dihapus.');
    }

    if ($role->users()->exists()) {
      if ($request->expectsJson()) {
        return response()->json(['message' => 'Role masih digunakan oleh user aktif.'], 422);
      }
      return redirect()->route('dashboard.roles.index')->with('error', 'Role masih digunakan oleh user aktif.');
    }

    Gate::authorize('delete', $role);

    DB::beginTransaction();
    try {
      $role->role_permissions()->delete();
      $role->deleted_by = Auth::id();
      $role->save();
      $role->delete();

      DB::commit();
    } catch (\Throwable $e) {
      DB::rollBack();

      if ($request->expectsJson()) {
        return response()->json(['message' => 'Gagal menghapus role.'], 500);
      }

      return redirect()->route('dashboard.roles.index')->with('error', 'Gagal menghapus role.');
    }

    if ($request->expectsJson()) {
      return response()->json(['message' => 'Role berhasil dihapus.']);
    }

    return redirect()->route('dashboard.roles.index')->with('success', 'Role berhasil dihapus.');
  }
}
