<?php
namespace App\Http\Middleware;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
  /**
   * The root template that's loaded on the first page visit.
   *
   * @see https://inertiajs.com/server-side-setup#root-template
   *
   * @var string
   */
  protected $rootView = 'app';

  /**
   * Determines the current asset version.
   *
   * @see https://inertiajs.com/asset-versioning
   */
  public function version(Request $request): ?string
  {
    return parent::version($request);
  }

  /**
   * Define the props that are shared by default.
   *
   * @see https://inertiajs.com/shared-data
   *
   * @return array<string, mixed>
   */
  public function share(Request $request)
  {
    /** @var User|null $user */
    $user        = $request->user();
    $permissions = [];
    $role_slug   = null;

    if ($user && $user->role_id) {
      $user->loadMissing('role.role_permissions.permission');
      $role_slug = $user->role?->slug;

      if ($user->role) {
        foreach ($user->role->role_permissions as $role_permission) {
          if ($role_permission->permission) {
            $permissions[] = $role_permission->permission->slug;
          }
        }
      }
    }

    $shared_user = $user ? array_merge($user->toArray(), [
      'is_admin'    => $user->hasRole('admin'),
      'role'        => $role_slug,
      'role_name'   => $user->role?->name,
      'roles'       => $role_slug ? [$role_slug] : [],
      'permissions' => $permissions,
    ]) : null;

    $cart_count = 0;
    if ($user) {
      $cart_id = Cart::where('user_id', $user->id_user)->value('id_cart');
      if ($cart_id) {
        $cart_count = CartItem::where('cart_id', $cart_id)->sum('qty');
      }
    }

    return array_merge(parent::share($request), [
      'auth'       => [
        'user'        => $shared_user,
        'permissions' => $permissions,
      ],
      'search'     => $request->search,
      'cart_count' => $cart_count,
      'flash'      => [
        'success'          => $request->session()->get('success'),
        'checkout_success' => $request->session()->get('checkout_success'),
        'error'            => $request->session()->get('error'),
      ],
    ]);
  }
}
