<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dashboard\BrandController;
use App\Http\Controllers\Dashboard\CategoryController;
use App\Http\Controllers\Dashboard\CheckoutController as DashboardCheckoutController;
use App\Http\Controllers\Dashboard\CustomerController;
use App\Http\Controllers\Dashboard\HomeController;
use App\Http\Controllers\Dashboard\PermissionController;
use App\Http\Controllers\Dashboard\ProductController;
use App\Http\Controllers\Dashboard\ProductVariantController;
use App\Http\Controllers\Dashboard\RoleController;
use App\Http\Controllers\Dashboard\SettingController;
use App\Http\Controllers\Dashboard\StaffController;
use App\Http\Controllers\Dashboard\StoreController;
use App\Http\Controllers\Dashboard\UserController;
use App\Http\Controllers\HistoryCheckoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'home'])->name('index');

Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login/store', [AuthController::class, 'storeLogin1'])->name('login.store');
Route::get('/login2', [AuthController::class, 'login2'])->name('login2');
Route::post('/login2/store', [AuthController::class, 'storeLogin2'])->name('login2.store');
Route::get('/register', [AuthController::class, 'register'])->name('register');
Route::post('/register/store', [AuthController::class, 'storeRegister'])->name('register.store');
Route::get('/forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
Route::get('/oauth/google', [AuthController::class, 'redirectToProvider'])->name('oauth.google');
Route::get('/oauth/google/callback', [AuthController::class, 'handleGoogleAuth'])->name('oauth.google.callback');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('cart')->group(function () {
  Route::get('/', [CartController::class, 'index'])->name('cart');
  Route::post('/apply', [CartController::class, 'apply'])->name('cart.apply');

  Route::middleware('auth')->group(function () {
    Route::post('/add', [CartController::class, 'create'])->name('cart.add');
    Route::put('/update', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/remove', [CartController::class, 'destroy'])->name('cart.remove');
    Route::delete('/clear', [CartController::class, 'destroyAll'])->name('cart.clear');
    Route::post('/sync', [CartController::class, 'sync'])->name('cart.sync');
    Route::post('/vouchers/apply', [CartController::class, 'addVoucher'])->name('cart.vouchers.apply');
    Route::delete('/vouchers/remove', [CartController::class, 'destroyVoucher'])->name('cart.vouchers.remove');
  });
});

Route::prefix('checkout')->name('checkout.')->middleware('auth')->group(function () {
  Route::get('/', [CheckoutController::class, 'index'])->name('index');
  Route::post('/buy-now', [CheckoutController::class, 'buy_now'])->name('buyNow');
  Route::post('/store', [CheckoutController::class, 'store'])->name('store');

  Route::prefix('history')->name('history.')->group(function () {
    Route::get('/', [HistoryCheckoutController::class, 'index'])->name('index');
    Route::get('/{checkout:id_checkout}', [HistoryCheckoutController::class, 'show'])->name('show');
    Route::put('/{checkout:id_checkout}/confirm-delivery', [HistoryCheckoutController::class, 'confirm_delivery'])->name('confirmDelivery');
    Route::put('/{checkout:id_checkout}/cancel', [HistoryCheckoutController::class, 'cancel'])->name('cancel');
    Route::post('/{checkout:id_checkout}/buy-again', [HistoryCheckoutController::class, 'buy_again'])->name('buyAgain');
  });

  Route::get('/{checkout}', [CheckoutController::class, 'show'])->name('show');
  Route::put('/{checkout}', [CheckoutController::class, 'update'])->name('update');
  Route::delete('/{checkout}', [CheckoutController::class, 'destroy'])->name('destroy');
});

Route::prefix('products')->name('products.')->group(function () {
  Route::get('/', [DashboardController::class, 'products'])->name('index');
  Route::get('/{product:slug}', [DashboardController::class, 'show'])->name('show');
  Route::prefix('sales')->name('sales.')->group(function () {
    // product discount
  });
});

Route::prefix('dashboard')->name('dashboard.')->middleware('auth')->group(function () {
  Route::get('/', [HomeController::class, 'index'])->middleware('permission:dashboard.view')->name('index');
  Route::prefix('charts')->name('charts.')->middleware('permission:dashboard.view')->group(function () {
    Route::get('/revenue', [HomeController::class, 'revenue_chart'])->name('revenue');
    Route::get('/orders', [HomeController::class, 'order_chart'])->name('orders');
    Route::get('/payments', [HomeController::class, 'payment_chart'])->name('payments');
    Route::get('/items-sold', [HomeController::class, 'item_sold_chart'])->name('itemsSold');
  });
  Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
  Route::get('/stores/search', [ProductController::class, 'search_stores'])->middleware('permission:products.view,products.create,products.update')->name('stores.search');

  Route::prefix('products')->name('products.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->middleware('permission:products.view')->name('index');
    Route::get('/add', [ProductController::class, 'create'])->middleware('permission:products.create')->name('create');
    Route::post('/store', [ProductController::class, 'store'])->middleware('permission:products.create')->name('store');
    Route::get('/edit/{product:slug}', [ProductController::class, 'edit'])->middleware('permission:products.update')->name('edit');
    Route::put('/update/{product:slug}', [ProductController::class, 'update'])->middleware('permission:products.update')->name('update');
    Route::delete('/delete/{product:slug}', [ProductController::class, 'destroy'])->middleware('permission:products.delete')->name('delete');
    Route::delete('/bulk-destroy', [ProductController::class, 'bulk_destroy'])->middleware('permission:products.delete')->name('bulkDestroy');
    Route::delete('/hard-delete/{product:slug}', [ProductController::class, 'hard_destroy'])->withTrashed()->middleware('permission:products.hard_delete')->name('hardDelete');
    Route::delete('/bulk-hard-delete', [ProductController::class, 'bulk_hard_destroy'])->middleware('permission:products.hard_delete')->name('bulkHardDelete');

    Route::prefix('{product:slug}/variants')->name('variants.')->group(function () {
      Route::get('/', [ProductVariantController::class, 'index'])->middleware('permission:product_variants.view')->name('index');
      Route::get('/add', [ProductVariantController::class, 'create'])->middleware('permission:product_variants.create')->name('create');
      Route::post('/store', [ProductVariantController::class, 'store'])->middleware('permission:product_variants.create')->name('store');
      Route::get('/edit/{variant:slug}', [ProductVariantController::class, 'edit'])->middleware('permission:product_variants.update,product_variants.update_operational')->name('edit');
      Route::put('/update/{variant:slug}', [ProductVariantController::class, 'update'])->middleware('permission:product_variants.update,product_variants.update_operational')->name('update');
      Route::delete('/delete/{variant:slug}', [ProductVariantController::class, 'destroy'])->middleware('permission:product_variants.delete')->name('delete');
      Route::delete('/bulk-destroy', [ProductVariantController::class, 'bulk_destroy'])->middleware('permission:product_variants.delete')->name('bulkDestroy');
      Route::delete('/hard-delete/{variant:slug}', [ProductVariantController::class, 'hard_destroy'])->withTrashed()->middleware('permission:product_variants.hard_delete')->name('hardDelete');
      Route::delete('/bulk-hard-delete', [ProductVariantController::class, 'bulk_hard_destroy'])->middleware('permission:product_variants.hard_delete')->name('bulkHardDelete');
    });

    Route::prefix('sales')->name('sales.')->group(function () {
      // product discount
    });
  });

  Route::prefix('users')->name('users.')->group(function () {
    Route::get('/', [UserController::class, 'index'])->middleware('permission:users.view,staff.view')->name('index');
    Route::get('/add', [UserController::class, 'create'])->middleware('permission:users.create,staff.create')->name('create');
    Route::post('/store', [UserController::class, 'store'])->middleware('permission:users.create,staff.create')->name('store');
    Route::get('/edit/{user:username}', [UserController::class, 'edit'])->middleware('permission:users.update,staff.update')->name('edit');
    Route::put('/update/{user:username}', [UserController::class, 'update'])->middleware('permission:users.update,staff.update')->name('update');
    Route::delete('/delete/{user:username}', [UserController::class, 'destroy'])->middleware('permission:users.delete,staff.delete')->name('delete');
    Route::delete('/bulk-destroy', [UserController::class, 'bulk_destroy'])->middleware('permission:users.delete,staff.delete')->name('bulkDestroy');
    Route::delete('/hard-delete/{user:username}', [UserController::class, 'hard_destroy'])->withTrashed()->middleware('permission:users.hard_delete')->name('hardDelete');
    Route::delete('/bulk-hard-delete', [UserController::class, 'bulk_hard_destroy'])->middleware('permission:users.hard_delete')->name('bulkHardDelete');
    Route::put('/reset-password/{user:username}', [UserController::class, 'resetPassword'])->middleware('permission:users.reset_password')->name('resetPassword');
    Route::put('/bulk-reset-password', [UserController::class, 'bulkResetPassword'])->middleware('permission:users.reset_password')->name('bulkResetPassword');
  });

  Route::prefix('customers')->name('customers.')->group(function () {
    Route::get('/', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('index');
    Route::get('/add', [CustomerController::class, 'create'])->middleware('permission:customers.create')->name('create');
    Route::post('/store', [CustomerController::class, 'store'])->middleware('permission:customers.create')->name('store');
    Route::get('/detail/{customer:username}', [CustomerController::class, 'show'])->withTrashed()->middleware('permission:customers.view')->name('show');
    Route::post('/{customer:username}/addresses', [CustomerController::class, 'store_address'])->middleware('permission:customers.update')->name('addresses.store');
    Route::put('/{customer:username}/addresses/{address:id_user_address}', [CustomerController::class, 'update_address'])->middleware('permission:customers.update')->name('addresses.update');
    Route::delete('/{customer:username}/addresses/{address:id_user_address}', [CustomerController::class, 'destroy_address'])->middleware('permission:customers.update')->name('addresses.delete');
    Route::delete('/delete/{customer:username}', [CustomerController::class, 'destroy'])->middleware('permission:customers.delete')->name('delete');
    Route::delete('/bulk-destroy', [CustomerController::class, 'bulk_destroy'])->middleware('permission:customers.delete')->name('bulkDestroy');
    Route::delete('/hard-delete/{customer:username}', [CustomerController::class, 'hard_destroy'])->withTrashed()->middleware('permission:customers.hard_delete')->name('hardDelete');
    Route::delete('/bulk-hard-delete', [CustomerController::class, 'bulk_hard_destroy'])->middleware('permission:customers.hard_delete')->name('bulkHardDelete');
    Route::put('/reset-password/{customer:username}', [CustomerController::class, 'reset_password'])->middleware('permission:customers.reset_password')->name('resetPassword');
    Route::put('/bulk-reset-password', [CustomerController::class, 'bulk_reset_password'])->middleware('permission:customers.reset_password')->name('bulkResetPassword');
  });

  Route::prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [StaffController::class, 'index'])->middleware('permission:staff.view')->name('index');
    Route::get('/add', [StaffController::class, 'create'])->middleware('permission:staff.create')->name('create');
    Route::post('/store', [StaffController::class, 'store'])->middleware('permission:staff.create')->name('store');
    Route::get('/edit/{staff:id_staff}', [StaffController::class, 'edit'])->middleware('permission:staff.update')->name('edit');
    Route::put('/update/{staff:id_staff}', [StaffController::class, 'update'])->middleware('permission:staff.update')->name('update');
    Route::delete('/delete/{staff:id_staff}', [StaffController::class, 'destroy'])->middleware('permission:staff.delete')->name('delete');
    Route::delete('/bulk-destroy', [StaffController::class, 'bulk_destroy'])->middleware('permission:staff.delete')->name('bulkDestroy');
    Route::delete('/hard-delete/{staff:id_staff}', [StaffController::class, 'hard_destroy'])->withTrashed()->middleware('permission:staff.hard_delete')->name('hardDelete');
    Route::delete('/bulk-hard-delete', [StaffController::class, 'bulk_hard_destroy'])->middleware('permission:staff.hard_delete')->name('bulkHardDelete');
  });

  Route::prefix('stores')->name('stores.')->group(function () {
    Route::get('/', [StoreController::class, 'index'])->middleware('permission:stores.view,stores.create,stores.update')->name('index');
    Route::get('/search-owners', [StoreController::class, 'search_owners'])->middleware('permission:stores.create,stores.update')->name('searchOwners');
    Route::get('/add', [StoreController::class, 'create'])->middleware('permission:stores.create')->name('create');
    Route::post('/store', [StoreController::class, 'store'])->middleware('permission:stores.create')->name('store');
    Route::get('/edit/{store:id_store}', [StoreController::class, 'edit'])->middleware('permission:stores.update')->name('edit');
    Route::put('/update/{store:id_store}', [StoreController::class, 'update'])->middleware('permission:stores.update')->name('update');
    Route::delete('/delete/{store:id_store}', [StoreController::class, 'destroy'])->middleware('permission:stores.delete')->name('delete');
    Route::delete('/bulk-destroy', [StoreController::class, 'bulk_destroy'])->middleware('permission:stores.delete')->name('bulkDestroy');
    Route::delete('/hard-delete/{store:id_store}', [StoreController::class, 'hard_destroy'])->withTrashed()->middleware('permission:stores.hard_delete')->name('hardDelete');
    Route::delete('/bulk-hard-delete', [StoreController::class, 'bulk_hard_destroy'])->middleware('permission:stores.hard_delete')->name('bulkHardDelete');
  });

  Route::prefix('roles')->name('roles.')->group(function () {
    Route::get('/', [RoleController::class, 'index'])->middleware('permission:roles.create,roles.update')->name('index');
    Route::get('/add', [RoleController::class, 'create'])->middleware('permission:roles.create')->name('create');
    Route::post('/store', [RoleController::class, 'store'])->middleware('permission:roles.create')->name('store');
    Route::get('/edit/{role:slug}', [RoleController::class, 'edit'])->middleware('permission:roles.update')->name('edit');
    Route::put('/update/{role:slug}', [RoleController::class, 'update'])->middleware('permission:roles.update')->name('update');
    Route::delete('/delete/{role:slug}', [RoleController::class, 'delete'])->middleware('permission:roles.delete')->name('delete');
  });

  Route::prefix('permissions')->name('permissions.')->group(function () {
    Route::get('/', [PermissionController::class, 'index'])->middleware('permission:permissions.view')->name('index');
    Route::get('/add', [PermissionController::class, 'create'])->middleware('permission:permissions.create')->name('create');
    Route::post('/store', [PermissionController::class, 'store'])->middleware('permission:permissions.create')->name('store');
    Route::get('/edit/{permission:slug}', [PermissionController::class, 'edit'])->middleware('permission:permissions.update')->name('edit');
    Route::put('/update/{permission:slug}', [PermissionController::class, 'update'])->middleware('permission:permissions.update')->name('update');
    Route::delete('/delete/{permission:slug}', [PermissionController::class, 'delete'])->middleware('permission:permissions.delete')->name('delete');
  });

  Route::prefix('brands')->name('brands.')->group(function () {
    Route::get('/', [BrandController::class, 'index'])->middleware('permission:brands.manage,brands.view')->name('index');
    Route::get('/add', [BrandController::class, 'create'])->middleware('permission:brands.create')->name('create');
    Route::post('/store', [BrandController::class, 'store'])->middleware('permission:brands.create')->name('store');
    Route::get('/edit/{brand:slug}', [BrandController::class, 'edit'])->middleware('permission:brands.update')->name('edit');
    Route::put('/update/{brand:slug}', [BrandController::class, 'update'])->middleware('permission:brands.update')->name('update');
    Route::delete('/delete/{brand:slug}', [BrandController::class, 'destroy'])->middleware('permission:brands.delete')->name('delete');
    Route::delete('/bulk-destroy', [BrandController::class, 'bulkDestroy'])->middleware('permission:brands.delete')->name('bulkDestroy');
  });

  Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->middleware('permission:categories.manage,categories.view')->name('index');
    Route::get('/add', [CategoryController::class, 'create'])->middleware('permission:categories.create')->name('create');
    Route::post('/store', [CategoryController::class, 'store'])->middleware('permission:categories.create')->name('store');
    Route::get('/edit/{category:slug}', [CategoryController::class, 'edit'])->middleware('permission:categories.update')->name('edit');
    Route::put('/update/{category:slug}', [CategoryController::class, 'update'])->middleware('permission:categories.update')->name('update');
    Route::delete('/delete/{category:slug}', [CategoryController::class, 'destroy'])->middleware('permission:categories.delete')->name('delete');
    Route::delete('/bulk-destroy', [CategoryController::class, 'bulkDestroy'])->middleware('permission:categories.delete')->name('bulkDestroy');
  });

  Route::prefix('checkouts')->name('checkouts.')->middleware('role:admin,owner')->group(function () {
    Route::get('/', [DashboardCheckoutController::class, 'index'])->middleware('permission:checkouts.view')->name('index');
    Route::get('/search-users', [DashboardCheckoutController::class, 'search_users'])->middleware('permission:checkouts.create')->name('searchUsers');
    Route::get('/users/{user:id_user}/addresses', [DashboardCheckoutController::class, 'user_addresses'])->middleware('permission:checkouts.create')->name('userAddresses');
    Route::get('/search-variants', [DashboardCheckoutController::class, 'search_variants'])->middleware('permission:checkouts.create')->name('searchVariants');
    Route::get('/add', [DashboardCheckoutController::class, 'create'])->middleware('permission:checkouts.create')->name('create');
    Route::post('/store', [DashboardCheckoutController::class, 'store'])->middleware('permission:checkouts.create')->name('store');
    Route::get('/detail/{checkout:id_checkout}', [DashboardCheckoutController::class, 'show'])->middleware('permission:checkouts.view')->name('show');
    Route::get('/edit/{checkout:id_checkout}', [DashboardCheckoutController::class, 'edit'])->middleware('permission:checkouts.update')->name('edit');
    Route::put('/update/{checkout:id_checkout}', [DashboardCheckoutController::class, 'update'])->middleware('permission:checkouts.update')->name('update');
    Route::delete('/delete/{checkout:id_checkout}', [DashboardCheckoutController::class, 'destroy'])->middleware('role:admin')->name('delete');
    Route::delete('/bulk-destroy', [DashboardCheckoutController::class, 'bulk_destroy'])->middleware('role:admin')->name('bulkDestroy');
    Route::delete('/hard-delete/{checkout:id_checkout}', [DashboardCheckoutController::class, 'hard_destroy'])->withTrashed()->middleware('role:admin')->name('hardDelete');
    Route::delete('/bulk-hard-delete', [DashboardCheckoutController::class, 'bulk_hard_destroy'])->middleware('role:admin')->name('bulkHardDelete');
  });

  Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [SettingController::class, 'index'])->middleware('permission:settings.view')->name('index');
    Route::get('/add', [SettingController::class, 'create'])->middleware('permission:settings.create')->name('create');
    Route::post('/store', [SettingController::class, 'store'])->middleware('permission:settings.create')->name('store');
    Route::get('/edit/{setting:id_setting}', [SettingController::class, 'edit'])->middleware('permission:settings.update')->name('edit');
    Route::put('/update/{setting:id_setting}', [SettingController::class, 'update'])->middleware('permission:settings.update')->name('update');
    Route::delete('/delete/{setting:id_setting}', [SettingController::class, 'destroy'])->middleware('permission:settings.delete')->name('delete');
  });
});

Route::fallback(function () {
  return abort(404, 'Page not found');
});
