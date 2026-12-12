<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CartVoucher extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_cart_voucher';

  protected $keyType = 'string';

  protected $table = 'cart_vouchers';

  protected $fillable = [
    'id_cart_voucher',
    'cart_id',
    'voucher_id',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  public function cart(): BelongsTo
  {
    return $this->belongsTo(Cart::class, 'cart_id', 'id_cart');
  }

  public function voucher(): BelongsTo
  {
    return $this->belongsTo(Voucher::class, 'voucher_id', 'id_voucher');
  }
}
