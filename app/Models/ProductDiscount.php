<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductDiscount extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_product_discount';

  protected $keyType = 'string';

  protected $table = 'product_discounts';

  protected $fillable = [
    'id_product_discount',
    'store_id',
    'name',
    'description',
    'discount_type',
    'discount_value',
    'is_active',
    'start_date',
    'end_date',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  protected $casts = [
    'discount_value' => 'float',
    'is_active'      => 'boolean',
    'start_date'     => 'datetime',
    'end_date'       => 'datetime',
  ];

  public function store(): BelongsTo
  {
    return $this->belongsTo(Store::class, 'store_id', 'id_store');
  }

  public function discount_product_variants(): HasMany
  {
    return $this->hasMany(DiscountProductVariant::class, 'product_discount_id', 'id_product_discount');
  }
}
