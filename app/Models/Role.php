<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Role extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_role';

  protected $keyType = 'string';

  protected $table = 'roles';

  protected $fillable = [
    'id_role',
    'name',
    'slug',
    'description',
    'is_system',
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
      'is_system' => 'boolean',
    ];
  }

  /**
   * Get users assigned to this role.
   */
  public function users(): HasMany
  {
    return $this->hasMany(User::class, 'role_id', 'id_role');
  }

  /**
   * Get pivot records linking this role with permissions.
   */
  public function role_permissions(): HasMany
  {
    return $this->hasMany(RolePermission::class, 'role_id', 'id_role');
  }
}
