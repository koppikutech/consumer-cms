<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ZQVoucherRedemption extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'zq_voucher_redemptions';
    protected $fillable = [
        'voucher_id',
        'customer_id',
        'status',
        'order_id',
        'cart_id',
        'applied_discount',
        'discount_method',
        'discount_type',
        'affected_items',
        'redeemed_at'
    ];

    protected $casts = [
        'applied_discount' => 'decimal:2',
        'affected_items' => 'array',
        'redeemed_at' => 'datetime'
    ];

    public function voucher()
    {
        return $this->belongsTo(ZQVoucher::class, 'voucher_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class, 'cart_id');
    }
}