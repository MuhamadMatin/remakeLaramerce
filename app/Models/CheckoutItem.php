<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CheckoutItem extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_checkout_item';

  protected $keyType = 'string';

  protected $table = 'checkout_items';

  protected $fillable = [
    'id_checkout_item',
    'checkout_id',
    'product_variant_id',
    'product_id',
    'store_id',
    'product_name',
    'variant_name',
    'color',
    'size',
    'sku',
    'image_path',
    'qty',
    'price_unit',
    'discount_unit',
    'final_price_unit',
    'subtotal',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  protected $casts = [
    'qty'              => 'integer',
    'price_unit'       => 'float',
    'discount_unit'    => 'float',
    'final_price_unit' => 'float',
    'subtotal'         => 'float',
  ];

  public function checkout(): BelongsTo
  {
    return $this->belongsTo(Checkout::class, 'checkout_id', 'id_checkout');
  }

  public function product_variant(): BelongsTo
  {
    return $this->belongsTo(ProductVariant::class, 'product_variant_id', 'id_product_variant');
  }

  public function product(): BelongsTo
  {
    return $this->belongsTo(Product::class, 'product_id', 'id_product');
  }

  public function store(): BelongsTo
  {
    return $this->belongsTo(Store::class, 'store_id', 'id_store');
  }
}
