<?php
namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
  /**
   * Determine whether the user can view category management list.
   */
  public function viewAny(User $user): bool
  {
    return $user->hasPermission(['categories.manage', 'categories.view']);
  }

  /**
   * Determine whether the user can view a category.
   */
  public function view(User $user, Category $category): bool
  {
    return $user->hasPermission(['categories.manage', 'categories.view']);
  }

  /**
   * Determine whether the user can show a category.
   */
  public function show(User $user, Category $category): bool
  {
    return $this->view($user, $category);
  }

  /**
   * Determine whether the user can open the category creation form.
   */
  public function create(User $user): bool
  {
    return $user->hasPermission('categories.create');
  }

  /**
   * Determine whether the user can store a newly created category.
   */
  public function store(User $user): bool
  {
    return $user->hasPermission('categories.create');
  }

  /**
   * Determine whether the user can open the category edit form.
   */
  public function edit(User $user, Category $category): bool
  {
    return $user->hasPermission('categories.update');
  }

  /**
   * Determine whether the user can update the category.
   */
  public function update(User $user, Category $category): bool
  {
    return $user->hasPermission('categories.update');
  }

  /**
   * Determine whether the user can soft delete the category.
   */
  public function delete(User $user, Category $category): bool
  {
    return $user->hasPermission('categories.delete');
  }

  /**
   * Determine whether the user can bulk soft delete categories.
   */
  public function deleteAny(User $user): bool
  {
    return $user->hasPermission('categories.delete');
  }

  /**
   * Determine whether the user can permanently delete the category.
   */
  public function forceDelete(User $user, Category $category): bool
  {
    return $user->hasPermission('categories.hard_delete');
  }

  /**
   * Determine whether the user can permanently delete multiple categories.
   */
  public function forceDeleteAny(User $user): bool
  {
    return $user->hasPermission('categories.hard_delete');
  }
}
