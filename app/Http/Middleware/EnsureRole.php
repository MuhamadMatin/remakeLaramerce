<?php
namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
  /**
   * Handle an incoming request by verifying the user holds one of the allowed roles.
   *
   * @param Closure(Request): (Response) $next
   */
  public function handle(Request $request, Closure $next, string ...$roles): Response
  {
    /** @var User|null $user */
    $user = $request->user();

    if (! $user) {
      return redirect()->route('login');
    }

    $allowed_roles = array_map('trim', $roles);
    $user_role     = $user->role?->slug;

    if (! empty($allowed_roles) && (! $user_role || ! in_array($user_role, $allowed_roles, true))) {
      abort(403, 'Role akun Anda tidak memiliki akses ke halaman ini.');
    }

    return $next($request);
  }
}
