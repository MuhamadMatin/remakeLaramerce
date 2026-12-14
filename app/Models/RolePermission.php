<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RolePermission extends Model
{
  use HasFactory;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_role_permission';

  protected $keyType = 'string';

  protected $table = 'role_permissions';

  protected $fillable = [
    'id_role_permission',
    'role_id',
    'permission_id',
    'created_by',
    'updated_by',
  ];

  /**
   * Get the role owning this pivot record.
   */
  public function role(): BelongsTo
  {
    return $this->belongsTo(Role::class, 'role_id', 'id_role');
  }

  /**
   * Get the permission attached to this pivot record.
   */
  public function permission(): BelongsTo
  {
    return $this->belongsTo(Permission::class, 'permission_id', 'id_permission');
  }
}
