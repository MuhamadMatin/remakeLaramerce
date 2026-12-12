<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CartItem extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_cart_item';

  protected $keyType = 'string';

  protected $table = 'cart_items';

  protected $fillable = [
    'id_cart_item',
    'cart_id',
    'product_variant_id',
    'is_selected',
    'qty',
    'price_unit',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  protected $casts = [
    'is_selected' => 'boolean',
    'qty'         => 'integer',
    'price_unit'  => 'integer',
  ];

  public function cart(): BelongsTo
  {
    return $this->belongsTo(Cart::class, 'cart_id', 'id_cart');
  }

  public function product_variant(): BelongsTo
  {
    return $this->belongsTo(ProductVariant::class, 'product_variant_id', 'id_product_variant');
  }

  public function variant(): BelongsTo
  {
    return $this->product_variant();
  }
}
