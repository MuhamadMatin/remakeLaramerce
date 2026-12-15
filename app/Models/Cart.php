<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cart extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_cart';

  protected $keyType = 'string';

  protected $table = 'carts';

  protected $fillable = [
    'id_cart',
    'user_id',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  public function user(): BelongsTo
  {
    return $this->belongsTo(User::class, 'user_id', 'id_user');
  }

  public function items(): HasMany
  {
    return $this->hasMany(CartItem::class, 'cart_id', 'id_cart');
  }

  public function cart_vouchers(): HasMany
  {
    return $this->hasMany(CartVoucher::class, 'cart_id', 'id_cart');
  }

  public function checkouts(): HasMany
  {
    return $this->hasMany(Checkout::class, 'cart_id', 'id_cart');
  }
}
