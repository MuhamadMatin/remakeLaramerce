<?php
namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
  /**
   * Handle an incoming request by verifying the user holds at least one required permission.
   *
   * @param Closure(Request): (Response) $next
   */
  public function handle(Request $request, Closure $next, string ...$permissions): Response
  {
    /** @var User|null $user */
    $user = $request->user();

    if (! $user) {
      return redirect()->route('login');
    }

    if (! empty($permissions)) {
      $user->loadMissing('role.role_permissions.permission');

      $user_permissions = [];
      if ($user->role) {
        foreach ($user->role->role_permissions as $role_permission) {
          if ($role_permission->permission) {
            $user_permissions[] = $role_permission->permission->slug;
          }
        }
      }

      $has_access = false;
      foreach ($permissions as $permission) {
        if (in_array(trim($permission), $user_permissions, true)) {
          $has_access = true;
          break;
        }
      }

      if (! $has_access) {
        abort(403, 'Anda tidak memiliki izin untuk mengakses fitur ini.');
      }
    }

    return $next($request);
  }
}
