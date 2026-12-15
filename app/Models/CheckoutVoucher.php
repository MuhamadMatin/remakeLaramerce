<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CheckoutVoucher extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_checkout_voucher';

  protected $keyType = 'string';

  protected $table = 'checkout_vouchers';

  protected $fillable = [
    'id_checkout_voucher',
    'checkout_id',
    'voucher_id',
    'code',
    'discount_amount',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  protected $casts = [
    'discount_amount' => 'float',
  ];

  public function checkout(): BelongsTo
  {
    return $this->belongsTo(Checkout::class, 'checkout_id', 'id_checkout');
  }

  public function voucher(): BelongsTo
  {
    return $this->belongsTo(Voucher::class, 'voucher_id', 'id_voucher');
  }
}
