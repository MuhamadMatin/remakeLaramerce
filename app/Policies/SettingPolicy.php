<?php
namespace App\Policies;

use App\Models\Setting;
use App\Models\User;

class SettingPolicy
{
  /**
   * Determine whether the user can view settings listings.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission('settings.view');
  }

  /**
   * Determine whether the user can view a setting.
   */
  public function view(User $user, Setting $setting): bool
  {
    return $user->hasPermission('settings.view');
  }

  /**
   * Determine whether the user can show a setting.
   */
  public function show(User $user, Setting $setting): bool
  {
    return $this->view($user, $setting);
  }

  /**
   * Determine whether the user can open the setting creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('settings.create');
  }

  /**
   * Determine whether the user can store a newly created setting.
   */
  public function store(User $user): bool
  {
    return $user->hasPermission('settings.create');
  }

  /**
   * Determine whether the user can open the setting edit form.
   */
  public function edit(User $user, Setting $setting): bool
  {
    return $user->hasPermission('settings.update');
  }

  /**
   * Determine whether the user can update the setting.
   */
  public function update(User $user, Setting $setting): bool
  {
    return $user->hasPermission('settings.update');
  }

  /**
   * Determine whether the user can soft delete the setting.
   */
  public function delete(User $user, Setting $setting): bool
  {
    return $user->hasPermission('settings.delete');
  }

  /**
   * Determine whether the user can bulk soft delete settings.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('settings.delete');
  }

  /**
   * Determine whether the user can permanently delete the setting.
   */
  public function forceDelete(User $user, Setting $setting): bool
  {
    return $user->hasPermission('settings.delete');
  }

  /**
   * Determine whether the user can permanently delete multiple settings.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('settings.delete');
  }
}
