<?php
namespace App\Providers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Checkout;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Staff;
use App\Models\Store;
use App\Models\User;
use App\Policies\BrandPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\CheckoutPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ProductVariantPolicy;
use App\Policies\RolePolicy;
use App\Policies\SettingPolicy;
use App\Policies\StaffPolicy;
use App\Policies\StorePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
  /**
   * Register any application services.
   */
  public function register(): void
  {
    //
  }

  /**
   * Bootstrap any application services.
   */
  public function boot(): void
  {
    $this->register_policies();
    $this->register_blade_directives();
  }

  /**
   * Register model authorization policies.
   */
  private function register_policies(): void
  {
    Gate::policy(Product::class, ProductPolicy::class);
    Gate::policy(ProductVariant::class, ProductVariantPolicy::class);
    Gate::policy(User::class, UserPolicy::class);
    Gate::policy(Brand::class, BrandPolicy::class);
    Gate::policy(Category::class, CategoryPolicy::class);
    Gate::policy(Role::class, RolePolicy::class);
    Gate::policy(Permission::class, PermissionPolicy::class);
    Gate::policy(Setting::class, SettingPolicy::class);
    Gate::policy(Staff::class, StaffPolicy::class);
    Gate::policy(Store::class, StorePolicy::class);
    Gate::policy(Checkout::class, CheckoutPolicy::class);
    Gate::policy('customer', CustomerPolicy::class);
  }

  /**
   * Register custom @role and @permission Blade directives.
   */
  private function register_blade_directives(): void
  {
    Blade::if('role', function (string | array $roles): bool {
      /** @var User|null $user */
      $user = Auth::user();

      return $user !== null && $user->hasRole($roles);
    });

    Blade::if('permission', function (string | array $permissions): bool {
      /** @var User|null $user */
      $user = Auth::user();

      return $user !== null && $user->hasPermission($permissions);
    });
  }
}
