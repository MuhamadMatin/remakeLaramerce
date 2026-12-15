<?php
namespace App\Policies;

use App\Models\Checkout;
use App\Models\User;

class CheckoutPolicy
{
  /**
   * Check whether the user can access the given checkout record.
   */
  private function can_access(User $user, Checkout $checkout): bool
  {
    if ($user->hasRole('admin')) {
      return true;
    }

    if ($checkout->user_id === $user->id_user) {
      return true;
    }

    if ($user->hasRole('owner')) {
      $owned_store_ids = $user->owners()->pluck('store_id')->filter()->all();
      if (! empty($owned_store_ids)) {
        return $checkout->items()->whereIn('store_id', $owned_store_ids)->exists();
      }
    }

    return false;
  }

  /**
   * Determine whether the user can view any checkouts.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission('checkouts.view');
  }

  /**
   * Determine whether the user can view the checkout.
   */
  public function view(User $user, Checkout $checkout): bool
  {
    return $user->hasPermission('checkouts.view') && $this->can_access($user, $checkout);
  }

  /**
   * Determine whether the user can show the checkout details.
   */
  public function show(User $user, Checkout $checkout): bool
  {
    return $this->view($user, $checkout);
  }

  /**
   * Determine whether the user can access the checkout creation page.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('checkouts.create');
  }

  /**
   * Determine whether the user can store a newly created checkout.
   */
  public function store(User $user): bool
  {
    return $user->hasPermission('checkouts.create');
  }

  /**
   * Determine whether the user can access the checkout edit form.
   */
  public function edit(User $user, Checkout $checkout): bool
  {
    return $user->hasPermission('checkouts.update') && $this->can_access($user, $checkout);
  }

  /**
   * Determine whether the user can update the checkout.
   */
  public function update(User $user, Checkout $checkout): bool
  {
    return $this->edit($user, $checkout);
  }

  /**
   * Determine whether the user can cancel and soft delete the checkout.
   */
  public function delete(User $user, Checkout $checkout): bool
  {
    if ($user->hasRole('admin') || $user->hasPermission('checkouts.delete')) {
      return true;
    }

    return $checkout->user_id === $user->id_user && $checkout->status === 'new';
  }

  /**
   * Determine whether the user can bulk soft delete checkouts.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasRole('admin') || $user->hasPermission('checkouts.delete');
  }

  /**
   * Determine whether the user can permanently delete the checkout.
   */
  public function forceDelete(User $user, Checkout $checkout): bool
  {
    return $user->hasRole('admin') || $user->hasPermission('checkouts.hard_delete');
  }

  /**
   * Determine whether the user can permanently delete multiple checkouts.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasRole('admin') || $user->hasPermission('checkouts.hard_delete');
  }
}
