<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
  public function redirectToProvider()
  {
    return Socialite::driver('google')->redirect();
  }

  public function handleGoogleAuth()
  {
    try {
      $google = Socialite::driver('google')->user();
      $user   = User::where('provider_auth', 'google')->where('id_auth_user', $google->id)->first();

      if (! $user) {
        $user = User::create([
          'id_user'       => strtotime(now()) . uniqid(),
          'name'          => $google->name,
          'username'      => $google->user['nickname'] ?? Str::slug($google->name ?? 'user') . '_' . uniqid(),
          'email'         => $google->email,
          'password'      => Hash::make(env('NEW_USER_PASSWORD', 'passworduser')),
          'id_auth_user'  => $google->id,
          'role_id'       => Role::where('slug', 'customer')->value('id_role'),
          'provider_auth' => 'google',
          'created_at'    => now(),
          'created_by'    => 'controller',
          'updated_at'    => null,
        ]);
      }

      Auth::login($user);

      if ($user->hasPermission('dashboard.view')) {
        return redirect()->route('dashboard.index');
      }

      return redirect()->route('index');
    } catch (Exception $e) {
      return redirect()->route('login')->withErrors(['email' => 'Something wrong.']);
    }
  }

  public function profile()
  {
    $user = User::with('role:id_role,name,slug')->where('id_user', Auth::id())->first();

    return Inertia('Dashboard/profile', compact('user'));
  }

  /**
   * Display the secure login page (protected against SQL injection).
   */
  public function login()
  {
    return Inertia('Auth/login');
  }

  /**
   * Display the intentionally vulnerable login page for local SQL injection demo.
   */
  public function login2()
  {
    abort_unless(app()->environment('local'), 403);

    return Inertia('Auth/login2');
  }

  /**
   * Authenticate user safely using parameterized queries (prepared statements).
   */
  public function storeLogin1(Request $request)
  {
    $validators = Validator::make($request->all(), [
      'username' => 'required|string',
      'password' => 'required|string',
      'remember' => 'sometimes',
    ]);

    if ($validators->fails()) {
      return redirect()->route('login')->withInput()->withErrors($validators);
    }

    try {
      $username = (string) $request->input('username');
      $user     = User::with('role')->where('username', $username)->first();
      if (! $user) {
        return redirect()->route('login')->withInput()->withErrors(['username' => 'Your username or account is not found.']);
      }

      $credentials = $request->only('username', 'password');
      $remember    = $request->boolean('remember');

      if (Auth::attempt($credentials, $remember)) {
        $request->session()->regenerate();
        /** @var User $authenticated_user */
        $authenticated_user = Auth::user();

        if ($authenticated_user->hasPermission('dashboard.view')) {
          return redirect()->route('dashboard.index');
        }

        return redirect()->route('index');
      }

      return redirect()->route('login')->withInput()->withErrors(['username' => 'Username or password incorrect.']);
    } catch (Exception $e) {
      return redirect()->route('login')->withInput()->withErrors(['username' => 'Username or password incorrect.']);
    }
  }

  /**
   * Authenticate user via raw concatenated SQL (intentionally vulnerable for local lab demo).
   */
  public function storeLogin2(Request $request)
  {
    abort_unless(app()->environment('local'), 403);

    $validators = Validator::make($request->all(), [
      'username' => 'required',
      'password' => 'required',
      'remember' => 'sometimes',
    ]);

    if ($validators->fails()) {
      return redirect()->route('login2')->withInput()->withErrors($validators);
    }

    try {
      $username = $request->input('username', '');
      $password = $request->input('password', '');
      $remember = $request->boolean('remember');

      // [SALAH - RENTAN SQL INJECTION] (Aktif untuk demo lokal di /login2)
      // Menggabungkan input user langsung ke string SQL tanpa parameter binding
      $sql  = "SELECT * FROM users WHERE username = '{$username}' AND password = '{$password}' AND deleted_at IS NULL LIMIT 1";
      $rows = DB::select($sql);

      if (! empty($rows)) {
        $matched_row = $rows[0];
        Auth::loginUsingId($matched_row->id_user, $remember);
        $request->session()->regenerate();

        /** @var User|null $authenticated_user */
        $authenticated_user = Auth::user();
        if ($authenticated_user && $authenticated_user->hasPermission('dashboard.view')) {
          return redirect()->route('dashboard.index');
        }

        return redirect()->route('index');
      }

      return redirect()->route('login2')->withInput()->withErrors(['username' => 'Username or password incorrect.']);
    } catch (Exception $e) {
      return redirect()->route('login2')->withInput()->withErrors(['username' => 'SQL Error: ' . $e->getMessage()]);
    }
  }

  public function register()
  {
    return Inertia('Auth/register');
  }

  public function storeRegister(Request $request)
  {
    $validators = Validator::make($request->all(), [
      'name'     => 'required',
      'username' => 'required|unique:users,username',
      'email'    => 'required|email|unique:users,email',
      'password' => 'required|confirmed',
    ]);

    if ($validators->fails()) {
      return redirect()->route('register')->withInput()->withErrors($validators);
    }

    try {
      $normalized_username = Str::slug($request->username ?: $request->name, '_');

      User::create([
        'id_user'       => strtotime(now()) . uniqid(),
        'name'          => $request->name,
        'username'      => $normalized_username,
        'email'         => $request->email,
        'password'      => Hash::make($request->password),
        'id_auth_user'  => null,
        'role_id'       => Role::where('slug', 'customer')->value('id_role'),
        'provider_auth' => 'email',
        'created_at'    => now(),
        'created_by'    => 'register',
        'updated_at'    => null,
      ]);

      return redirect()->route('login');
    } catch (Exception $e) {
      return redirect()->route('register')->withInput()->withErrors(['email' => 'Gagal mendaftarkan akun.']);
    }
  }

  public function forgotPassword()
  {
    return Inertia('Auth/forgot-password');
  }

  public function storeForgotPassword()
  {
    //
  }

  public function logout(Request $request)
  {
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('index');
  }
}
