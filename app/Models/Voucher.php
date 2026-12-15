<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_voucher';

  protected $keyType = 'string';

  protected $table = 'vouchers';

  protected $fillable = [
    'id_voucher',
    'store_id',
    'code',
    'name',
    'description',
    'discount_type',
    'discount_value',
    'min_purchase',
    'max_discount',
    'max_apply',
    'max_apply_per_user',
    'used_count',
    'is_stackable',
    'is_active',
    'start_date',
    'end_date',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  protected $casts = [
    'discount_value'     => 'float',
    'min_purchase'       => 'float',
    'max_discount'       => 'float',
    'max_apply'          => 'integer',
    'max_apply_per_user' => 'integer',
    'used_count'         => 'integer',
    'is_stackable'       => 'boolean',
    'is_active'          => 'boolean',
    'start_date'         => 'datetime',
    'end_date'           => 'datetime',
  ];

  public function store(): BelongsTo
  {
    return $this->belongsTo(Store::class, 'store_id', 'id_store');
  }

  public function voucher_categories(): HasMany
  {
    return $this->hasMany(VoucherCategory::class, 'voucher_id', 'id_voucher');
  }

  public function cart_vouchers(): HasMany
  {
    return $this->hasMany(CartVoucher::class, 'voucher_id', 'id_voucher');
  }

  public function checkout_vouchers(): HasMany
  {
    return $this->hasMany(CheckoutVoucher::class, 'voucher_id', 'id_voucher');
  }
}
