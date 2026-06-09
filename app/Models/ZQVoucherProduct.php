<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ZQVoucherProduct extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'zq_voucher_products';
    protected $fillable = ['voucher_id', 'product_id'];

    public function voucher()
    {
        return $this->belongsTo(ZQVoucher::class, 'voucher_id');
    }

    public function product()
    {
        return $this->belongsTo(ProductItem::class, 'product_id');
    }
}