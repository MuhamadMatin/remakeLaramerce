<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permission extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_permission';

  protected $keyType = 'string';

  protected $table = 'permissions';

  protected $fillable = [
    'id_permission',
    'name',
    'slug',
    'module',
    'description',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  /**
   * Get pivot records linking this permission with roles.
   */
  public function role_permissions(): HasMany
  {
    return $this->hasMany(RolePermission::class, 'permission_id', 'id_permission');
  }
}
