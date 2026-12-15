<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_staff';

  protected $keyType = 'string';

  protected $table = 'staffs';

  protected $fillable = [
    'id_staff',
    'user_id',
    'store_id',
    'is_active',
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
      'is_active' => 'boolean',
    ];
  }

  /**
   * Get the user assigned to this staff record.
   */
  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class, 'user_id', 'id_user');
  }

  /**
   * Get the store where this staff member is assigned.
   */
  public function store(): BelongsTo
  {
    return $this->belongsTo(Store::class, 'store_id', 'id_store');
  }
}
