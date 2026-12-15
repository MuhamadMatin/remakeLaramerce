<?php
namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
  /**
   * Check whether the user can access the given product's store scope.
   */
  private function can_access(User $user, Product $product): bool
  {
    if ($user->hasRole('admin')) {
      return true;
    }

    if ($user->hasRole('staff')) {
      return in_array($product->store_id, $user->staffs()->where('is_active', true)->pluck('store_id')->all(), true);
    }

    return in_array($product->store_id, $user->owners()->pluck('store_id')->all(), true);
  }

  /**
   * Determine whether the user can view any products.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission('products.view');
  }

  /**
   * Determine whether the user can view the product.
   */
  public function view(User $user, Product $product): bool
  {
    return $user->hasPermission('products.view') && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can show the product details.
   */
  public function show(User $user, Product $product): bool
  {
    return $this->view($user, $product);
  }

  /**
   * Determine whether the user can access the product creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('products.create');
  }

  /**
   * Determine whether the user can store a newly created product.
   */
  public function store(User $user): bool
  {
    return $user->hasPermission('products.create');
  }

  /**
   * Determine whether the user can access the product edit form.
   */
  public function edit(User $user, Product $product): bool
  {
    return $user->hasPermission('products.update') && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can update the product.
   */
  public function update(User $user, Product $product): bool
  {
    return $this->edit($user, $product);
  }

  /**
   * Determine whether the user can soft delete the product.
   */
  public function delete(User $user, Product $product): bool
  {
    return $user->hasPermission('products.delete') && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can bulk soft delete products.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('products.delete');
  }

  /**
   * Determine whether the user can permanently delete the product.
   */
  public function forceDelete(User $user, Product $product): bool
  {
    return $user->hasPermission('products.hard_delete');
  }

  /**
   * Determine whether the user can permanently delete multiple products.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('products.hard_delete');
  }
}
