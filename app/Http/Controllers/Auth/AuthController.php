<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
  /**
   * Redirect authenticated users based on dashboard access permission.
   */
  private function redirect_after_login(User $user)
  {
    if ($user->hasPermission('dashboard.view')) {
      return redirect()->route('dashboard.index');
    }

    return redirect()->route('index');
  }

  /**
   * Resolve default customer role ID for self-registration.
   */
  private function default_customer_role_id(): ?string
  {
    return Role::where('slug', 'customer')->value('id_role');
  }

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
          'role_id'       => $this->default_customer_role_id(),
          'name'          => $google->name,
          'username'      => $google->user['nickname'] ?? Str::slug((string) $google->name) . '_' . uniqid(),
          'email'         => $google->email,
          'password'      => Hash::make(env('NEW_USER_PASSWORD', 'passworduser')),
          'id_auth_user'  => $google->id,
          'provider_auth' => 'google',
          'created_at'    => now(),
          'created_by'    => 'controller',
          'updated_at'    => null,
        ]);
      }

      Auth::login($user);

      return $this->redirect_after_login($user);
    } catch (Exception $e) {
      return redirect()->route('login')->withErrors(['email' => 'Something wrong.']);
    }
  }

  public function profile()
  {
    $user = User::with('role:id_role,name,slug')->where('id_user', Auth::id())->first();

    return Inertia('Dashboard/profile', compact('user'));
  }

  public function login()
  {
    return Inertia('Auth/login');
  }

  public function storeLogin(Request $request)
  {
    $validators = Validator::make($request->all(), [
      'username' => 'required',
      'password' => 'required',
      'remember' => 'sometimes',
    ]);

    if ($validators->fails()) {
      return redirect()->route('login')->withInput()->withErrors($validators);
    }

    try {
      $user = User::with('role')->where('username', $request->username)->first();
      if (! $user) {
        return redirect()->route('login')->withErrors(['username' => 'Your username or account is not found.']);
      }

      $credentials = $request->only('username', 'password');
      $remember    = $request->boolean('remember');

      if (Auth::attempt($credentials, $remember)) {
        $request->session()->regenerate();
        /** @var User $authenticated_user */
        $authenticated_user = Auth::user();

        return $this->redirect_after_login($authenticated_user);
      }

      return redirect()->route('login')->withInput()->withErrors(['username' => 'Username or password incorrect.']);
    } catch (Exception $e) {
      return redirect()->route('login')->withInput()->withErrors(['username' => 'Username or password incorrect.']);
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
      $normalized_username = Str::slug((string) ($request->username ?: $request->name), '_');

      User::create([
        'id_user'       => strtotime(now()) . uniqid(),
        'role_id'       => $this->default_customer_role_id(),
        'name'          => $request->name,
        'username'      => $normalized_username,
        'email'         => $request->email,
        'password'      => Hash::make($request->password),
        'id_auth_user'  => null,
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
