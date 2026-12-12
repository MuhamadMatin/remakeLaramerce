<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VoucherCategory extends Model
{
  use HasFactory, SoftDeletes;

  public $incrementing = false;

  public $timestamps = true;

  protected $primaryKey = 'id_voucher_category';

  protected $keyType = 'string';

  protected $table = 'voucher_categories';

  protected $fillable = [
    'id_voucher_category',
    'voucher_id',
    'category_id',
    'created_by',
    'updated_by',
    'deleted_by',
  ];

  public function voucher(): BelongsTo
  {
    return $this->belongsTo(Voucher::class, 'voucher_id', 'id_voucher');
  }

  public function category(): BelongsTo
  {
    return $this->belongsTo(Category::class, 'category_id', 'id_category');
  }
}
