<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Checkout extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_checkout';

  protected $keyType = 'string';

  protected $table = 'checkouts';

  protected $fillable = [
    'id_checkout',
    'checkout_code',
    'user_id',
    'user_address_id',
    'cart_id',
    'source',
    'recipient_name',
    'recipient_phone',
    'recipient_email',
    'shipping_address',
    'shipping_zip_code',
    'shipping_label',
    'shipping_method',
    'shipping_cost',
    'payment_method',
    'payment_status',
    'subtotal',
    'product_discount_total',
    'voucher_discount_total',
    'total_price',
    'status',
    'notes',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  protected $casts = [
    'shipping_cost'          => 'float',
    'subtotal'               => 'float',
    'product_discount_total' => 'float',
    'voucher_discount_total' => 'float',
    'total_price'            => 'float',
  ];

  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class, 'user_id', 'id_user');
  }

  public function user_address(): BelongsTo
  {
    return $this->belongsTo(UserAddress::class, 'user_address_id', 'id_user_address');
  }

  public function cart(): BelongsTo
  {
    return $this->belongsTo(Cart::class, 'cart_id', 'id_cart');
  }

  public function items(): HasMany
  {
    return $this->hasMany(CheckoutItem::class, 'checkout_id', 'id_checkout');
  }

  public function checkout_vouchers(): HasMany
  {
    return $this->hasMany(CheckoutVoucher::class, 'checkout_id', 'id_checkout');
  }
}
