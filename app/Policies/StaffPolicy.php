<?php
namespace App\Policies;

use App\Models\Staff;
use App\Models\User;

class StaffPolicy
{
  /**
   * Check whether the actor can access the given staff record's store scope.
   */
  private function can_access(User $user, Staff $staff): bool
  {
    if ($user->hasRole('admin')) {
      return true;
    }

    return in_array($staff->store_id, $user->owners()->pluck('store_id')->all(), true);
  }

  /**
   * Determine whether the user can view any staff records.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission('staff.view');
  }

  /**
   * Determine whether the user can view a staff record.
   */
  public function view(User $user, Staff $staff): bool
  {
    return $user->hasPermission('staff.view') && $this->can_access($user, $staff);
  }

  /**
   * Determine whether the user can show a staff record.
   */
  public function show(User $user, Staff $staff): bool
  {
    return $this->view($user, $staff);
  }

  /**
   * Determine whether the user can open the staff creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('staff.create');
  }

  /**
   * Determine whether the user can store a newly created staff record.
   */
  public function store(User $user): bool
  {
    return $this->create($user);
  }

  /**
   * Determine whether the user can open the staff edit form.
   */
  public function edit(User $user, Staff $staff): bool
  {
    return $user->hasPermission('staff.update') && $this->can_access($user, $staff);
  }

  /**
   * Determine whether the user can update the staff record.
   */
  public function update(User $user, Staff $staff): bool
  {
    return $this->edit($user, $staff);
  }

  /**
   * Determine whether the user can soft delete the staff record.
   */
  public function delete(User $user, Staff $staff): bool
  {
    return $user->hasPermission('staff.delete') && $this->can_access($user, $staff);
  }

  /**
   * Determine whether the user can bulk soft delete staff records.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('staff.delete');
  }

  /**
   * Determine whether the user can permanently delete the staff record.
   */
  public function forceDelete(User $user, Staff $staff): bool
  {
    return $user->hasPermission('staff.hard_delete');
  }

  /**
   * Determine whether the user can permanently delete multiple staff records.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('staff.hard_delete');
  }
}
