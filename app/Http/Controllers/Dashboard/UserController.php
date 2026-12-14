<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UserController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index(Request $request)
  {
    $query = User::select([
      'id_user', 'name', 'username',
      'email', 'number_phone', 'photo',
      'provider_auth', 'created_at', 'deleted_at', 'deleted_by',
    ]);

    if ($request->deleted_records === 'with') {
      $query->withTrashed();
    } elseif ($request->deleted_records === 'only') {
      $query->onlyTrashed();
    }

    if ($request->search) {
      $query->where(function ($q) use ($request) {
        $q->where('name', 'like', "%{$request->search}%")
          ->orWhere('username', 'like', "%{$request->search}%")
          ->orWhere('number_phone', 'like', "%{$request->search}%");
      });
    }

    if ($request->date_from) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->date_to) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    $query->orderBy($request->sort ?? 'name', $request->direction ?? 'asc');

    $per_page = $request->per_page ?? 10;
    $users    = $query->paginate($per_page)->withQueryString();

    return Inertia('Dashboard/Users/index', [
      'users'   => $users,
      'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'date_from', 'date_to', 'deleted_records']),
    ]);
  }

  /**
   * Display the specified resource.
   */
  public function show(User $user)
  {
    //
  }

  /**
   * Show the form for creating a new resource.
   */
  public function create()
  {
    return Inertia('Dashboard/Users/add');
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
    $validate = Validator::make($request->all(), [
      'name'     => 'required',
      'username' => 'required|unique:users,username',
      'email'    => 'required|unique:users,email',
      'phone'    => 'required|min:10|max:15',
      'photo'    => 'sometimes|nullable|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.brands.create')->withErrors($validate)->withInput();
    }

    DB::beginTransaction();
    try {
      $photo_path = null;
      if ($request->photo) {
        $photo_path = $request->file('image')->store('brands', 'public');
      }

      $user = User::create([
        'id_user'      => strtotime(now()) . uniqid(),
        'name'         => $request->name,
        'username'     => Str::slug($request->slug),
        'email'        => $request->email,
        'number_phone' => $request->phone,
        'photo'        => $photo_path,
        'created_by'   => Auth::id(),
        'created_at'   => now(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.users.index');
    } catch (\Exception $e) {
      DB::rollBack();
      return redirect()->route('dashboard.users.create')->with('err', 'Failed create user');
    }
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(User $user)
  {
    return Inertia('Dashboard/Users/edit', compact('user'));
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, User $user)
  {
    $validate = Validator::make($request->all(), [
      'name'     => 'required',
      'username' => 'required|unique:users,username',
      'email'    => 'required|unique:users,email',
      'phone'    => 'required|min:10|max:15',
      'photo'    => 'sometimes|nullable|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.brands.edit', $user->username)->withErrors($validate)->withInput();
    }

    DB::beginTransaction();
    try {
      // $photo_path = null;
      // if ($request->photo) {
      //   $photo_path = $request->file('image')->store('brands', 'public');
      // }

      $image_path = $brand->image_path;
      if ($request->image && Storage::disk('public')->exists($image_path)) {
        Storage::disk('public')->delete($image_path);

        $image_path = $request->file('image')->store('brands', 'public');
      }

      $user = User::create([
        'id_user'      => strtotime(now()) . uniqid(),
        'name'         => $request->name,
        'username'     => Str::slug($request->slug),
        'email'        => $request->email,
        'number_phone' => $request->phone,
        'photo'        => $photo_path,
        'created_by'   => Auth::id(),
        'created_at'   => now(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.users.index');
    } catch (\Exception $e) {
      DB::rollBack();
      return redirect()->route('dashboard.users.edit', $user->username)->with('err', 'Failed create user');
    }
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(User $user)
  {
    DB::beginTransaction();
    try {
      $user->deleted_at = now();
      $user->deleted_by = Auth::id();
      $user->save();
      $user->delete();

      DB::commit();
      return redirect()->route('dashboard.users.index')->withSuccess('Success delete user')->withInput();
    } catch (\Throwable $e) {
      DB::rollback();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal delete user'])->withInput();
    }
  }

  /**
   * Reset password for a single user.
   */
  public function resetPassword(User $user)
  {
    DB::beginTransaction();
    try {
      $user->password   = Hash::make(env('RESET_PASSWORD'));
      $user->updated_by = Auth::id();
      $user->save();

      DB::commit();
      return redirect()->route('dashboard.users.index')->withSuccess('Password berhasil direset.');
    } catch (\Throwable $e) {
      DB::rollback();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal reset password.']);
    }
  }

  /**
   * Bulk reset password for multiple users.
   */
  public function bulkResetPassword(Request $request)
  {
    $validate = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.users.index')->withErrors($validate);
    }

    DB::beginTransaction();
    try {
      User::whereIn('id_user', $request->ids)->update([
        'password'   => Hash::make(env('RESET_PASSWORD')),
        'updated_by' => Auth::id(),
      ]);

      DB::commit();
      return redirect()->route('dashboard.users.index')->withSuccess('Password user terpilih berhasil direset.');
    } catch (\Throwable $e) {
      DB::rollback();
      return redirect()->route('dashboard.users.index')->withErrors(['error' => 'Gagal reset password user terpilih.']);
    }
  }
}
