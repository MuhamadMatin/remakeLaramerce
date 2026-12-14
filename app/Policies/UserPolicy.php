<?php
namespace App\Policies;

use App\Models\User;

class UserPolicy
{
  /**
   * Determine whether the user can view user listings.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission(['users.view', 'staff.view']);
  }

  /**
   * Determine whether the user can view a specific target user.
   */
  public function view(User $user, User $target_user): bool
  {
    if ($user->hasPermission('users.view')) {
      return true;
    }

    return $user->hasPermission('staff.view') && $target_user->hasRole('staff');
  }

  /**
   * Determine whether the user can show a specific target user.
   */
  public function show(User $user, User $target_user): bool
  {
    return $this->view($user, $target_user);
  }

  /**
   * Determine whether the user can open the user creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission(['users.create', 'staff.create']);
  }

  /**
   * Determine whether the user can store a newly created user.
   */
  public function store(User $user): bool
  {
    return $this->create($user);
  }

  /**
   * Determine whether the user can open the edit form for the target user.
   */
  public function edit(User $user, User $target_user): bool
  {
    if ($user->hasPermission('users.update')) {
      return true;
    }

    return $user->hasPermission('staff.update') && $target_user->hasRole('staff');
  }

  /**
   * Determine whether the user can update the target user.
   */
  public function update(User $user, User $target_user): bool
  {
    return $this->edit($user, $target_user);
  }

  /**
   * Determine whether the user can soft delete the target user.
   */
  public function delete(User $user, User $target_user): bool
  {
    if ($user->id_user === $target_user->id_user) {
      return false;
    }

    if ($user->hasPermission('users.delete')) {
      return true;
    }

    return $user->hasPermission('staff.delete') && $target_user->hasRole('staff');
  }

  /**
   * Determine whether the user can bulk soft delete users.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission(['users.delete', 'staff.delete']);
  }

  /**
   * Determine whether the user can permanently delete the target user.
   */
  public function forceDelete(User $user, User $target_user): bool
  {
    if ($user->id_user === $target_user->id_user) {
      return false;
    }

    return $user->hasPermission('users.hard_delete');
  }

  /**
   * Determine whether the user can permanently delete multiple users.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('users.hard_delete');
  }

  /**
   * Determine whether the user can reset user passwords.
   */
  public function resetPassword(User $user): bool
  {
    return $user->hasPermission('users.reset_password');
  }
}
