<?php
namespace App\Policies;

use App\Models\Brand;
use App\Models\User;

class BrandPolicy
{
  /**
   * Determine whether the user can view brand management list.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission(['brands.manage', 'brands.view']);
  }

  /**
   * Determine whether the user can view a brand.
   */
  public function view(User $user, Brand $brand): bool
  {
    return $user->hasPermission(['brands.manage', 'brands.view']);
  }

  /**
   * Determine whether the user can show a brand.
   */
  public function show(User $user, Brand $brand): bool
  {
    return $this->view($user, $brand);
  }

  /**
   * Determine whether the user can open the brand creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('brands.create');
  }

  /**
   * Determine whether the user can store a newly created brand.
   */
  public function store(User $user): bool
  {
    return $user->hasPermission('brands.create');
  }

  /**
   * Determine whether the user can open the brand edit form.
   */
  public function edit(User $user, Brand $brand): bool
  {
    return $user->hasPermission('brands.update');
  }

  /**
   * Determine whether the user can update the brand.
   */
  public function update(User $user, Brand $brand): bool
  {
    return $user->hasPermission('brands.update');
  }

  /**
   * Determine whether the user can soft delete the brand.
   */
  public function delete(User $user, Brand $brand): bool
  {
    return $user->hasPermission('brands.delete');
  }

  /**
   * Determine whether the user can bulk soft delete brands.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('brands.delete');
  }

  /**
   * Determine whether the user can permanently delete the brand.
   */
  public function forceDelete(User $user, Brand $brand): bool
  {
    return $user->hasPermission('brands.hard_delete');
  }

  /**
   * Determine whether the user can permanently delete multiple brands.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('brands.hard_delete');
  }
}
