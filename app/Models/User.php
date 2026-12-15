<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
  use HasFactory, Notifiable, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_user';

  protected $keyType = 'string';

  protected $table = 'users';

  protected $fillable = [
    'id_user',
    'name',
    'username',
    'email',
    'password',
    'number_phone',
    'photo',
    'provider_auth',
    'id_auth_user',
    'role_id',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  /**
   * Get the attributes that should be cast.
   *
   * @return array<string, string>
   */
  protected function casts(): array
  {
    return [
      'email_verified_at' => 'datetime',
      'password'          => 'hashed',
    ];
  }

  /**
   * Get the role assigned to this user.
   */
  public function role(): BelongsTo
  {
    return $this->belongsTo(Role::class, 'role_id', 'id_role');
  }

  public function cart(): HasOne
  {
    return $this->hasOne(Cart::class, 'user_id', 'id_user');
  }

  public function carts(): HasMany
  {
    return $this->hasMany(Cart::class, 'user_id', 'id_user');
  }

  public function checkouts(): HasMany
  {
    return $this->hasMany(Checkout::class, 'user_id', 'id_user');
  }

  public function user_addresses(): HasMany
  {
    return $this->hasMany(UserAddress::class, 'user_id', 'id_user');
  }

  public function owners(): HasMany
  {
    return $this->hasMany(Owner::class, 'user_id', 'id_user');
  }

  /**
   * Get staff store assignments belonging to this user.
   */
  public function staffs(): HasMany
  {
    return $this->hasMany(Staff::class, 'user_id', 'id_user');
  }

  /**
   * Check whether the user holds the given role slug(s).
   *
   * @param string|array<int, string> $roles
   */
  public function hasRole(string | array $roles): bool
  {
    if (! $this->role_id) {
      return false;
    }

    $role_slug = $this->role?->slug;
    if (! $role_slug) {
      return false;
    }

    $target_roles = is_array($roles) ? $roles : [$roles];

    return in_array($role_slug, $target_roles, true);
  }

  /**
   * Check whether the user's role contains the given permission slug(s).
   *
   * @param string|array<int, string> $permissions
   */
  public function hasPermission(string | array $permissions): bool
  {
    if (! $this->role_id) {
      return false;
    }

    $this->loadMissing('role.role_permissions.permission');

    $user_permissions = [];
    if ($this->role) {
      foreach ($this->role->role_permissions as $role_permission) {
        if ($role_permission->permission) {
          $user_permissions[] = $role_permission->permission->slug;
        }
      }
    }

    $target_permissions = is_array($permissions) ? $permissions : [$permissions];

    foreach ($target_permissions as $target_permission) {
      if (in_array($target_permission, $user_permissions, true)) {
        return true;
      }
    }

    return false;
  }
}
