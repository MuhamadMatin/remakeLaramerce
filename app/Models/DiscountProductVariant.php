<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DiscountProductVariant extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_discount_product_variant';

  protected $keyType = 'string';

  protected $table = 'discount_product_variants';

  protected $fillable = [
    'id_discount_product_variant',
    'product_discount_id',
    'product_variant_id',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  public function product_discount(): BelongsTo
  {
    return $this->belongsTo(ProductDiscount::class, 'product_discount_id', 'id_product_discount');
  }

  public function product_variant(): BelongsTo
  {
    return $this->belongsTo(ProductVariant::class, 'product_variant_id', 'id_product_variant');
  }
}
