<?php
namespace App\Policies;

use App\Models\Checkout;
use App\Models\User;

class CustomerPolicy
{
  /**
   * Check whether the actor can access the given customer record.
   */
  private function can_access(User $user, User $customer): bool
  {
    if (! $customer->hasRole('customer')) {
      return false;
    }

    if ($user->hasRole('admin')) {
      return true;
    }

    if ($user->hasRole('owner')) {
      $owned_store_ids = $user->owners()
        ->whereNotNull('store_id')
        ->pluck('store_id')
        ->all();

      if (empty($owned_store_ids)) {
        return false;
      }

      return Checkout::where('checkouts.user_id', $customer->id_user)
        ->join('checkout_items', 'checkout_items.checkout_id', '=', 'checkouts.id_checkout')
        ->whereNull('checkout_items.deleted_at')
        ->whereIn('checkout_items.store_id', $owned_store_ids)
        ->exists();
    }

    return false;
  }

  /**
   * Determine whether the user can view any customer records.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission('customers.view');
  }

  /**
   * Determine whether the user can view the customer record.
   */
  public function view(User $user, User $customer): bool
  {
    return $user->hasPermission('customers.view') && $this->can_access($user, $customer);
  }

  /**
   * Determine whether the user can show the customer details.
   */
  public function show(User $user, User $customer): bool
  {
    return $this->view($user, $customer);
  }

  /**
   * Determine whether the user can open the customer creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('customers.create');
  }

  /**
   * Determine whether the user can store a newly created customer.
   */
  public function store(User $user): bool
  {
    return $this->create($user);
  }

  /**
   * Determine whether the user can edit the customer's shipping addresses.
   */
  public function edit(User $user, User $customer): bool
  {
    return $user->hasPermission('customers.update') && $this->can_access($user, $customer);
  }

  /**
   * Determine whether the user can update the customer's shipping addresses.
   */
  public function update(User $user, User $customer): bool
  {
    return $this->edit($user, $customer);
  }

  /**
   * Determine whether the user can soft delete the customer.
   */
  public function delete(User $user, User $customer): bool
  {
    if ($user->id_user === $customer->id_user) {
      return false;
    }

    return $user->hasPermission('customers.delete') && $this->can_access($user, $customer);
  }

  /**
   * Determine whether the user can bulk soft delete customers.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('customers.delete');
  }

  /**
   * Determine whether the user can permanently delete the customer.
   */
  public function forceDelete(User $user, User $customer): bool
  {
    if ($user->id_user === $customer->id_user) {
      return false;
    }

    return $user->hasPermission('customers.hard_delete') && $this->can_access($user, $customer);
  }

  /**
   * Determine whether the user can permanently delete multiple customers.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('customers.hard_delete');
  }

  /**
   * Determine whether the user can reset customer passwords.
   */
  public function resetPassword(User $user): bool
  {
    return $user->hasPermission('customers.reset_password');
  }
}
