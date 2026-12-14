<?php
namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
  /**
   * Determine whether the user can view role listings.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission('roles.view');
  }

  /**
   * Determine whether the user can view a role.
   */
  public function view(User $user, Role $role): bool
  {
    return $user->hasPermission('roles.view');
  }

  /**
   * Determine whether the user can show a role.
   */
  public function show(User $user, Role $role): bool
  {
    return $this->view($user, $role);
  }

  /**
   * Determine whether the user can open the role creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('roles.create');
  }

  /**
   * Determine whether the user can store a newly created role.
   */
  public function store(User $user): bool
  {
    return $user->hasPermission('roles.create');
  }

  /**
   * Determine whether the user can open the role edit form.
   */
  public function edit(User $user, Role $role): bool
  {
    return $user->hasPermission('roles.update');
  }

  /**
   * Determine whether the user can update the role.
   */
  public function update(User $user, Role $role): bool
  {
    return $user->hasPermission('roles.update');
  }

  /**
   * Determine whether the user can soft delete the role.
   */
  public function delete(User $user, Role $role): bool
  {
    return $user->hasPermission('roles.delete') && ! $role->is_system && ! $role->users()->exists();
  }

  /**
   * Determine whether the user can bulk soft delete roles.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('roles.delete');
  }

  /**
   * Determine whether the user can permanently delete the role.
   */
  public function forceDelete(User $user, Role $role): bool
  {
    return $this->delete($user, $role);
  }

  /**
   * Determine whether the user can permanently delete multiple roles.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('roles.delete');
  }
}
