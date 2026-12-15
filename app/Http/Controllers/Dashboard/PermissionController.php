<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\RolePermission;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class PermissionController extends Controller
{
  /**
   * Display a listing of permissions.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', Permission::class);

    $query = Permission::select([
      'id_permission',
      'name',
      'slug',
      'module',
      'description',
      'created_at',
      'deleted_at',
      'deleted_by',
    ])->withCount('role_permissions as roles_count');

    if ($request->filled('search')) {
      $search_term = trim($request->search);

      if (strlen($search_term) >= 3) {
        $query->whereFullText(['name', 'slug', 'module'], $search_term);
      } else {
        $query->where(function ($sub_query) use ($search_term) {
          $sub_query->where('name', 'like', "{$search_term}%")
            ->orWhere('slug', 'like', "{$search_term}%")
            ->orWhere('module', 'like', "{$search_term}%");
        });
      }
    }

    if ($request->filled('module')) {
      $query->where('module', $request->module);
    }

    if ($request->filled('date_from')) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->filled('date_to')) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    $sort_key       = $request->sort ?? 'module';
    $sort_direction = strtolower($request->direction ?? 'asc') === 'desc' ? 'desc' : 'asc';
    $allowed_sorts  = ['name', 'slug', 'module', 'roles_count', 'created_at'];

    if (in_array($sort_key, $allowed_sorts, true)) {
      $query->orderBy($sort_key, $sort_direction);
    } else {
      $query->orderBy('module', 'asc')->orderBy('slug', 'asc');
    }

    $per_page    = (int) ($request->per_page ?? 15);
    $permissions = $query->paginate($per_page)->withQueryString();
    $modules     = Permission::select('module')->distinct()->orderBy('module', 'asc')->pluck('module')->values()->all();

    $payload = [
      'permissions' => $permissions,
      'modules'     => $modules,
      'filters'     => $request->only(['search', 'module', 'sort', 'direction', 'per_page', 'date_from', 'date_to']),
    ];

    if ($request->expectsJson()) {
      return response()->json($payload);
    }

    return Inertia('Dashboard/Permissions/index', $payload);
  }

  /**
   * Show the form for creating a new permission.
   */
  public function create(Request $request)
  {
    Gate::authorize('create', Permission::class);

    $payload = [
      'modules' => Permission::select('module')->distinct()->orderBy('module', 'asc')->pluck('module')->values()->all(),
    ];

    if ($request->expectsJson()) {
      return response()->json($payload);
    }

    return Inertia('Dashboard/Permissions/add', $payload);
  }

  /**
   * Store a newly created permission in storage.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Permission::class);

    $validator = Validator::make($request->all(), [
      'name'        => 'required|string|max:255',
      'slug'        => 'required|string|max:120|unique:permissions,slug',
      'module'      => 'required|string|max:64',
      'description' => 'nullable|string',
    ]);

    if ($validator->fails()) {
      if ($request->expectsJson()) {
        return response()->json(['errors' => $validator->errors()], 422);
      }
      return redirect()->route('dashboard.permissions.create')->withErrors($validator)->withInput();
    }

    DB::beginTransaction();
    try {
      $permission = Permission::create([
        'id_permission' => strtotime(now()) . uniqid(),
        'name'          => $request->name,
        'slug'          => trim($request->slug),
        'module'        => trim($request->module),
        'description'   => $request->description,
        'created_by'    => Auth::id(),
        'updated_by'    => Auth::id(),
      ]);

      DB::commit();
    } catch (\Throwable $e) {
      DB::rollBack();

      if ($request->expectsJson()) {
        return response()->json(['message' => 'Gagal menambahkan permission.'], 500);
      }

      return redirect()->route('dashboard.permissions.create')->with('error', 'Gagal menambahkan permission.');
    }

    if ($request->expectsJson()) {
      return response()->json(['message' => 'Permission berhasil ditambahkan.', 'permission' => $permission], 201);
    }

    if ($request->boolean('create_another')) {
      return redirect()->route('dashboard.permissions.create')->with('success', 'Permission berhasil ditambahkan.');
    }

    return redirect()->route('dashboard.permissions.index')->with('success', 'Permission berhasil ditambahkan.');
  }

  /**
   * Show the form for editing the specified permission.
   */
  public function edit(Request $request, Permission $permission)
  {
    Gate::authorize('edit', $permission);

    $payload = [
      'permission' => $permission,
      'modules'    => Permission::select('module')->distinct()->orderBy('module', 'asc')->pluck('module')->values()->all(),
    ];

    if ($request->expectsJson()) {
      return response()->json($payload);
    }

    return Inertia('Dashboard/Permissions/edit', $payload);
  }

  /**
   * Update the specified permission in storage.
   */
  public function update(Request $request, Permission $permission)
  {
    Gate::authorize('update', $permission);

    $validator = Validator::make($request->all(), [
      'name'        => 'required|string|max:255',
      'slug'        => 'required|string|max:120|unique:permissions,slug,' . $permission->id_permission . ',id_permission',
      'module'      => 'required|string|max:64',
      'description' => 'nullable|string',
    ]);

    if ($validator->fails()) {
      if ($request->expectsJson()) {
        return response()->json(['errors' => $validator->errors()], 422);
      }
      return redirect()->route('dashboard.permissions.edit', $permission->slug)->withErrors($validator)->withInput();
    }

    DB::beginTransaction();
    try {
      $permission->update([
        'name'        => $request->name,
        'slug'        => trim($request->slug),
        'module'      => trim($request->module),
        'description' => $request->description,
        'updated_by'  => Auth::id(),
      ]);

      DB::commit();
    } catch (\Throwable $e) {
      DB::rollBack();

      if ($request->expectsJson()) {
        return response()->json(['message' => 'Gagal memperbarui permission.'], 500);
      }

      return redirect()->route('dashboard.permissions.edit', $permission->slug)->with('error', 'Gagal memperbarui permission.');
    }

    if ($request->expectsJson()) {
      return response()->json(['message' => 'Permission berhasil diperbarui.', 'permission' => $permission->fresh()]);
    }

    return redirect()->route('dashboard.permissions.index')->with('success', 'Permission berhasil diperbarui.');
  }

  /**
   * Soft delete the specified permission and detach its role mappings.
   */
  public function delete(Request $request, Permission $permission)
  {
    Gate::authorize('delete', $permission);

    DB::beginTransaction();
    try {
      RolePermission::where('permission_id', $permission->id_permission)->delete();
      $permission->deleted_by = Auth::id();
      $permission->save();
      $permission->delete();

      DB::commit();
    } catch (\Throwable $e) {
      DB::rollBack();

      if ($request->expectsJson()) {
        return response()->json(['message' => 'Gagal menghapus permission.'], 500);
      }

      return redirect()->route('dashboard.permissions.index')->with('error', 'Gagal menghapus permission.');
    }

    if ($request->expectsJson()) {
      return response()->json(['message' => 'Permission berhasil dihapus.']);
    }

    return redirect()->route('dashboard.permissions.index')->with('success', 'Permission berhasil dihapus.');
  }
}
