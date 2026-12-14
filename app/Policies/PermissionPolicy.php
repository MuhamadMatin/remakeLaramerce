<?php
namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class PermissionPolicy
{
  /**
   * Determine whether the user can view permission listings.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission('permissions.view');
  }

  /**
   * Determine whether the user can view a permission.
   */
  public function view(User $user, Permission $permission): bool
  {
    return $user->hasPermission('permissions.view');
  }

  /**
   * Determine whether the user can show a permission.
   */
  public function show(User $user, Permission $permission): bool
  {
    return $this->view($user, $permission);
  }

  /**
   * Determine whether the user can open the permission creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('permissions.create');
  }

  /**
   * Determine whether the user can store a newly created permission.
   */
  public function store(User $user): bool
  {
    return $user->hasPermission('permissions.create');
  }

  /**
   * Determine whether the user can open the permission edit form.
   */
  public function edit(User $user, Permission $permission): bool
  {
    return $user->hasPermission('permissions.update');
  }

  /**
   * Determine whether the user can update the permission.
   */
  public function update(User $user, Permission $permission): bool
  {
    return $user->hasPermission('permissions.update');
  }

  /**
   * Determine whether the user can soft delete the permission.
   */
  public function delete(User $user, Permission $permission): bool
  {
    return $user->hasPermission('permissions.delete');
  }

  /**
   * Determine whether the user can bulk soft delete permissions.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('permissions.delete');
  }

  /**
   * Determine whether the user can permanently delete the permission.
   */
  public function forceDelete(User $user, Permission $permission): bool
  {
    return $user->hasPermission('permissions.delete');
  }

  /**
   * Determine whether the user can permanently delete multiple permissions.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('permissions.delete');
  }
}
