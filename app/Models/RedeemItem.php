<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RedeemItem extends Model
{
    use SoftDeletes;

    protected $table = 'redeem_items';

    protected $fillable = [
        'redeem_id',
        'customer_id',
        'value',
        'item_sku',
        'redeemPoint',
        'type',
        'description',
        'json_array',
        'is_used',
    ];

    protected $dates = ['deleted_at'];
}
