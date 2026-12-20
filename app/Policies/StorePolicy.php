<?php
namespace App\Policies;

use App\Models\Store;
use App\Models\User;

class StorePolicy
{
  /**
   * Check whether the actor can access the given store record.
   */
  private function can_access(User $user, Store $store): bool
  {
    if ($user->hasRole('admin')) {
      return true;
    }

    $owner_ids       = $user->owners()->pluck('id_owner')->all();
    $owned_store_ids = $user->owners()->whereNotNull('store_id')->pluck('store_id')->all();

    return in_array($store->owner_id, $owner_ids, true)
      || in_array($store->id_store, $owned_store_ids, true);
  }

  /**
   * Determine whether the user can view the store list.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission(['stores.view', 'stores.create', 'stores.update']);
  }

  /**
   * Determine whether the user can view a store.
   */
  public function view(User $user, Store $store): bool
  {
    return $user->hasPermission(['stores.view', 'stores.update']) && $this->can_access($user, $store);
  }

  /**
   * Determine whether the user can show a store.
   */
  public function show(User $user, Store $store): bool
  {
    return $this->view($user, $store);
  }

  /**
   * Determine whether the user can open the store creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('stores.create');
  }

  /**
   * Determine whether the user can store a newly created store.
   */
  public function store(User $user): bool
  {
    return $this->create($user);
  }

  /**
   * Determine whether the user can open the store edit form.
   */
  public function edit(User $user, Store $store): bool
  {
    return $user->hasPermission('stores.update') && $this->can_access($user, $store);
  }

  /**
   * Determine whether the user can update the store.
   */
  public function update(User $user, Store $store): bool
  {
    return $this->edit($user, $store);
  }

  /**
   * Determine whether the user can soft delete the store.
   */
  public function delete(User $user, Store $store): bool
  {
    return $user->hasPermission('stores.delete') && $this->can_access($user, $store);
  }

  /**
   * Determine whether the user can bulk soft delete stores.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('stores.delete');
  }

  /**
   * Determine whether the user can permanently delete the store.
   */
  public function forceDelete(User $user, Store $store): bool
  {
    return $user->hasRole('admin') && $user->hasPermission('stores.hard_delete');
  }

  /**
   * Determine whether the user can permanently delete multiple stores.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasRole('admin') && $user->hasPermission('stores.hard_delete');
  }
}
