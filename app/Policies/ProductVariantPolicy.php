<?php
namespace App\Policies;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

class ProductVariantPolicy
{
  /**
   * Check whether the user can access the parent product's store scope.
   */
  private function can_access(User $user, Product $product): bool
  {
    if ($user->hasRole('admin')) {
      return true;
    }

    if ($user->hasRole('staff')) {
      return in_array($product->store_id, $user->staffs()->where('is_active', true)->pluck('store_id')->all(), true
      );
    }

    return in_array($product->store_id, $user->owners()->pluck('store_id')->all(), true);
  }

  /**
   * Determine whether the user can view any variants of a product.
   */
  public function viewAny(User $user, Product $product): bool
  {
    return $user->hasPermission('product_variants.view') && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can view a product variant.
   */
  public function view(User $user, ProductVariant $variant, Product $product): bool
  {
    return $user->hasPermission('product_variants.view') && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can show a product variant.
   */
  public function show(User $user, ProductVariant $variant, Product $product): bool
  {
    return $this->view($user, $variant, $product);
  }

  /**
   * Determine whether the user can open the variant creation form.
   */
  public function create(User $user, Product $product): bool
  {
    return $user->hasPermission('product_variants.create') && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can store a newly created variant.
   */
  public function store(User $user, Product $product): bool
  {
    return $this->create($user, $product);
  }

  /**
   * Determine whether the user can open the variant edit form.
   */
  public function edit(User $user, ProductVariant $variant, Product $product): bool
  {
    return $user->hasPermission(['product_variants.update', 'product_variants.update_operational'])
    && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can update a product variant.
   */
  public function update(User $user, ProductVariant $variant, Product $product): bool
  {
    return $this->edit($user, $variant, $product);
  }

  /**
   * Determine whether the user can soft delete a product variant.
   */
  public function delete(User $user, ProductVariant $variant, Product $product): bool
  {
    return $user->hasPermission('product_variants.delete') && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can bulk soft delete product variants.
   */
  public function deleteAny(User $user, Product $product): bool
  {
    return $user->hasPermission('product_variants.delete') && $this->can_access($user, $product);
  }

  /**
   * Determine whether the user can permanently delete a product variant.
   */
  public function forceDelete(User $user, ProductVariant $variant): bool
  {
    return $user->hasPermission('product_variants.hard_delete');
  }

  /**
   * Determine whether the user can permanently delete multiple product variants.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('product_variants.hard_delete');
  }

  /**
   * Determine whether the user is allowed to modify a variant's SKU.
   */
  public function updateSku(User $user): bool
  {
    return $user->hasPermission('product_variants.update');
  }
}
