<?php
namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
  /**
   * Seed the default system roles, application permissions, and role-permission mappings idempotently.
   */
  public function run(): void
  {
    $roles_data       = $this->role_definitions();
    $permissions_data = $this->permission_definitions();

    $roles_by_slug       = [];
    $permissions_by_slug = [];

    // Seed roles
    foreach ($roles_data as $role_item) {
      $role = Role::withTrashed()->where('slug', $role_item['slug'])->first();

      if ($role) {
        if ($role->trashed()) {
          $role->restore();
        }
        $role->update([
          'name'        => $role_item['name'],
          'description' => $role_item['description'],
          'is_system'   => true,
          'updated_by'  => 'seeder',
        ]);
      } else {
        $role = Role::create([
          'id_role'     => $role_item['id_role'],
          'name'        => $role_item['name'],
          'slug'        => $role_item['slug'],
          'description' => $role_item['description'],
          'is_system'   => true,
          'created_by'  => 'seeder',
          'updated_by'  => 'seeder',
        ]);
      }

      $roles_by_slug[$role->slug] = $role;
    }

    // Seed permissions
    foreach ($permissions_data as $permission_item) {
      $permission = Permission::withTrashed()->where('slug', $permission_item['slug'])->first();

      if ($permission) {
        if ($permission->trashed()) {
          $permission->restore();
        }
        $permission->update([
          'name'        => $permission_item['name'],
          'module'      => $permission_item['module'],
          'description' => $permission_item['description'],
          'updated_by'  => 'seeder',
        ]);
      } else {
        $permission = Permission::create([
          'id_permission' => 'prm_' . md5($permission_item['slug']),
          'name'          => $permission_item['name'],
          'slug'          => $permission_item['slug'],
          'module'        => $permission_item['module'],
          'description'   => $permission_item['description'],
          'created_by'    => 'seeder',
          'updated_by'    => 'seeder',
        ]);
      }

      $permissions_by_slug[$permission->slug] = $permission;
    }

    // Sync role_permissions matrix
    $role_permission_matrix = $this->role_permission_matrix(array_keys($permissions_by_slug));

    foreach ($role_permission_matrix as $role_slug => $assigned_permission_slugs) {
      $role = $roles_by_slug[$role_slug] ?? null;
      if (! $role) {
        continue;
      }

      $assigned_permission_ids = [];

      foreach ($assigned_permission_slugs as $permission_slug) {
        $permission = $permissions_by_slug[$permission_slug] ?? null;
        if (! $permission) {
          continue;
        }

        $assigned_permission_ids[] = $permission->id_permission;

        $existing_pivot = RolePermission::where('role_id', $role->id_role)
          ->where('permission_id', $permission->id_permission)
          ->first();

        if (! $existing_pivot) {
          RolePermission::create([
            'id_role_permission' => 'rpm_' . md5($role->slug . ':' . $permission->slug),
            'role_id'            => $role->id_role,
            'permission_id'      => $permission->id_permission,
            'created_by'         => 'seeder',
            'updated_by'         => 'seeder',
          ]);
        }
      }

      RolePermission::where('role_id', $role->id_role)
        ->whereNotIn('permission_id', $assigned_permission_ids)
        ->delete();
    }

    if ($this->command) {
      $this->command->info(sprintf(
        'Seeded %d roles and %d permissions successfully.',
        count($roles_by_slug),
        count($permissions_by_slug)
      ));
    }
  }

  /**
   * Default system role definitions.
   *
   * @return array<int, array<string, mixed>>
   */
  private function role_definitions(): array
  {
    return [
      [
        'id_role'     => 'rol_admin',
        'name'        => 'Administrator',
        'slug'        => 'admin',
        'description' => 'Full system administrator with unrestricted access including hard delete and role-permission management.',
      ],
      [
        'id_role'     => 'rol_owner',
        'name'        => 'Store Owner',
        'slug'        => 'owner',
        'description' => 'Store owner with dashboard, catalog, discount, voucher, store, staff, and checkout management without hard delete.',
      ],
      [
        'id_role'     => 'rol_staff',
        'name'        => 'Store Staff',
        'slug'        => 'staff',
        'description' => 'Operational staff with dashboard view and CRUD access to products, discounts, and vouchers without hard delete.',
      ],
      [
        'id_role'     => 'rol_customer',
        'name'        => 'Customer',
        'slug'        => 'customer',
        'description' => 'Storefront shopper with access to catalog browsing, cart, checkout, checkout history, and personal profile.',
      ],
    ];
  }

  /**
   * Application-only permission definitions grouped by module.
   *
   * @return array<int, array<string, string>>
   */
  private function permission_definitions(): array
  {
    return [
      // Dashboard
      $this->make_permission('dashboard.view', 'View Dashboard', 'dashboard', 'Access dashboard overview page'),

      // Products
      $this->make_permission('products.view', 'View Products', 'products', 'View products list and details'),
      $this->make_permission('products.create', 'Create Products', 'products', 'Add new products'),
      $this->make_permission('products.update', 'Update Products', 'products', 'Edit existing products'),
      $this->make_permission('products.delete', 'Soft Delete Products', 'products', 'Soft delete products'),
      $this->make_permission('products.hard_delete', 'Hard Delete Products', 'products', 'Permanently delete products'),

      // Product variants
      $this->make_permission('product_variants.view', 'View Product Variants', 'product_variants', 'View product variants'),
      $this->make_permission('product_variants.create', 'Create Product Variants', 'product_variants', 'Add new product variants'),
      $this->make_permission('product_variants.update', 'Update Product Variants', 'product_variants', 'Edit all product variant fields including SKU'),
      $this->make_permission('product_variants.update_operational', 'Update Product Variant Operational Fields', 'product_variants', 'Edit variant price, stock, and status without altering SKU'),
      $this->make_permission('product_variants.delete', 'Soft Delete Product Variants', 'product_variants', 'Soft delete product variants'),
      $this->make_permission('product_variants.hard_delete', 'Hard Delete Product Variants', 'product_variants', 'Permanently delete product variants'),

      // Discounts
      $this->make_permission('discounts.view', 'View Discounts', 'discounts', 'View product discounts'),
      $this->make_permission('discounts.create', 'Create Discounts', 'discounts', 'Add new product discounts'),
      $this->make_permission('discounts.update', 'Update Discounts', 'discounts', 'Edit product discounts'),
      $this->make_permission('discounts.delete', 'Soft Delete Discounts', 'discounts', 'Soft delete product discounts'),
      $this->make_permission('discounts.hard_delete', 'Hard Delete Discounts', 'discounts', 'Permanently delete product discounts'),

      // Vouchers
      $this->make_permission('vouchers.view', 'View Vouchers', 'vouchers', 'View vouchers'),
      $this->make_permission('vouchers.create', 'Create Vouchers', 'vouchers', 'Add new vouchers'),
      $this->make_permission('vouchers.update', 'Update Vouchers', 'vouchers', 'Edit vouchers'),
      $this->make_permission('vouchers.delete', 'Soft Delete Vouchers', 'vouchers', 'Soft delete vouchers'),
      $this->make_permission('vouchers.hard_delete', 'Hard Delete Vouchers', 'vouchers', 'Permanently delete vouchers'),

      // Brands
      $this->make_permission('brands.view', 'View Brands', 'brands', 'View brands for catalog and dropdowns'),
      $this->make_permission('brands.manage', 'Manage Brands Page', 'brands', 'Access brand management dashboard module'),
      $this->make_permission('brands.create', 'Create Brands', 'brands', 'Add new brands'),
      $this->make_permission('brands.update', 'Update Brands', 'brands', 'Edit existing brands'),
      $this->make_permission('brands.delete', 'Soft Delete Brands', 'brands', 'Soft delete brands'),
      $this->make_permission('brands.hard_delete', 'Hard Delete Brands', 'brands', 'Permanently delete brands'),

      // Categories
      $this->make_permission('categories.view', 'View Categories', 'categories', 'View categories for catalog and dropdowns'),
      $this->make_permission('categories.manage', 'Manage Categories Page', 'categories', 'Access category management dashboard module'),
      $this->make_permission('categories.create', 'Create Categories', 'categories', 'Add new categories'),
      $this->make_permission('categories.update', 'Update Categories', 'categories', 'Edit existing categories'),
      $this->make_permission('categories.delete', 'Soft Delete Categories', 'categories', 'Soft delete categories'),
      $this->make_permission('categories.hard_delete', 'Hard Delete Categories', 'categories', 'Permanently delete categories'),

      // Stores & owners
      $this->make_permission('stores.view', 'View Stores', 'stores', 'View store information'),
      $this->make_permission('stores.create', 'Create Stores', 'stores', 'Create new stores'),
      $this->make_permission('stores.update', 'Update Stores', 'stores', 'Edit store profiles'),
      $this->make_permission('stores.delete', 'Soft Delete Stores', 'stores', 'Soft delete stores'),
      $this->make_permission('stores.hard_delete', 'Hard Delete Stores', 'stores', 'Permanently delete stores'),
      $this->make_permission('owners.view', 'View Store Owners', 'stores', 'View store ownership records'),
      $this->make_permission('owners.manage', 'Manage Store Owners', 'stores', 'Manage store owners'),

      // Users
      $this->make_permission('users.view', 'View All Users', 'users', 'View all user accounts'),
      $this->make_permission('users.create', 'Create Users', 'users', 'Create any user account'),
      $this->make_permission('users.update', 'Update Users', 'users', 'Edit any user account'),
      $this->make_permission('users.delete', 'Soft Delete Users', 'users', 'Soft delete any user account'),
      $this->make_permission('users.hard_delete', 'Hard Delete Users', 'users', 'Permanently delete user accounts'),
      $this->make_permission('users.reset_password', 'Reset User Passwords', 'users', 'Reset user passwords'),

      // Staff management (owner & admin scope)
      $this->make_permission('staff.view', 'View Staff', 'staff', 'View staff store assignments'),
      $this->make_permission('staff.create', 'Create Staff', 'staff', 'Assign users as store staff'),
      $this->make_permission('staff.update', 'Update Staff', 'staff', 'Edit staff store assignments and status'),
      $this->make_permission('staff.delete', 'Soft Delete Staff', 'staff', 'Soft delete staff store assignments'),
      $this->make_permission('staff.hard_delete', 'Hard Delete Staff', 'staff', 'Permanently delete staff store assignments'),

      // Customers
      $this->make_permission('customers.view', 'View Customers', 'customers', 'View customer accounts and order summaries'),
      $this->make_permission('customers.create', 'Create Customers', 'customers', 'Create new customer accounts'),
      $this->make_permission('customers.update', 'Manage Customer Addresses', 'customers', 'Add, edit, delete, and set primary customer addresses'),
      $this->make_permission('customers.delete', 'Soft Delete Customers', 'customers', 'Soft delete customer accounts'),
      $this->make_permission('customers.hard_delete', 'Hard Delete Customers', 'customers', 'Permanently delete customer accounts'),
      $this->make_permission('customers.reset_password', 'Reset Customer Passwords', 'customers', 'Reset customer account passwords'),

      // Checkouts
      $this->make_permission('checkouts.view', 'View Checkouts', 'checkouts', 'View checkout and order transactions'),
      $this->make_permission('checkouts.create', 'Create Checkouts', 'checkouts', 'Submit new checkout transactions'),
      $this->make_permission('checkouts.update', 'Update Checkouts', 'checkouts', 'Update checkout status and fulfillment'),
      $this->make_permission('checkouts.history', 'View Checkout History', 'checkouts', 'View personal checkout history'),

      // Roles
      $this->make_permission('roles.view', 'View Roles', 'roles', 'View role definitions and mappings'),
      $this->make_permission('roles.create', 'Create Roles', 'roles', 'Create new role definitions'),
      $this->make_permission('roles.update', 'Update Roles', 'roles', 'Edit roles and assign permissions'),
      $this->make_permission('roles.delete', 'Soft Delete Roles', 'roles', 'Soft delete custom roles'),

      // Permissions
      $this->make_permission('permissions.view', 'View Permissions', 'permissions', 'View permission definitions'),
      $this->make_permission('permissions.create', 'Create Permissions', 'permissions', 'Create new permission definitions'),
      $this->make_permission('permissions.update', 'Update Permissions', 'permissions', 'Edit permission definitions'),
      $this->make_permission('permissions.delete', 'Soft Delete Permissions', 'permissions', 'Soft delete permission definitions'),

      // Settings
      $this->make_permission('settings.view', 'View Settings', 'settings', 'View global application settings'),
      $this->make_permission('settings.create', 'Create Settings', 'settings', 'Add new application settings'),
      $this->make_permission('settings.update', 'Update Settings', 'settings', 'Modify application settings'),
      $this->make_permission('settings.delete', 'Soft Delete Settings', 'settings', 'Soft delete application settings'),

      // Audit
      $this->make_permission('records.view_deleted', 'View Deleted Records', 'audit', 'Inspect soft-deleted records via withTrashed and onlyTrashed filters'),
    ];
  }

  /**
   * Role-to-permission assignment matrix for the 4 system roles.
   *
   * @param array<int, string> $all_permission_slugs
   * @return array<string, array<int, string>>
   */
  private function role_permission_matrix(array $all_permission_slugs): array
  {
    return [
      'admin'    => $all_permission_slugs,
      'owner'    => [
        'dashboard.view',
        'products.view',
        'products.create',
        'products.update',
        'products.delete',
        'product_variants.view',
        'product_variants.create',
        'product_variants.update',
        'product_variants.delete',
        'discounts.view',
        'discounts.create',
        'discounts.update',
        'discounts.delete',
        'vouchers.view',
        'vouchers.create',
        'vouchers.update',
        'vouchers.delete',
        'brands.view',
        'categories.view',
        'stores.view',
        'stores.create',
        'stores.update',
        'stores.delete',
        'owners.view',
        'staff.view',
        'staff.create',
        'staff.update',
        'staff.delete',
        'customers.view',
        'checkouts.view',
        'checkouts.create',
        'checkouts.update',
      ],
      'staff'    => [
        'dashboard.view',
        'products.view',
        'products.create',
        'products.update',
        'products.delete',
        'product_variants.view',
        'product_variants.create',
        'product_variants.update_operational',
        'product_variants.delete',
        'discounts.view',
        'discounts.create',
        'discounts.update',
        'discounts.delete',
        'vouchers.view',
        'vouchers.create',
        'vouchers.update',
        'vouchers.delete',
        'brands.view',
        'categories.view',
        'stores.view',
      ],
      'customer' => [
        'products.view',
        'product_variants.view',
        'discounts.view',
        'vouchers.view',
        'brands.view',
        'categories.view',
        'stores.view',
        'checkouts.view',
        'checkouts.create',
        'checkouts.history',
      ],
    ];
  }

  /**
   * Build a standardized permission definition entry.
   *
   * @return array<string, string>
   */
  private function make_permission(
    string $slug,
    string $name,
    string $module,
    string $description
  ): array {
    return [
      'slug'        => $slug,
      'name'        => $name,
      'module'      => $module,
      'description' => $description,
    ];
  }
}
