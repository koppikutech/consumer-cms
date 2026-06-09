<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VoucherItem extends Model
{
    use SoftDeletes;

    protected $table = 'voucher_items';

    protected $fillable = [
        'voucher_id',
        'json_array',
        'is_used',
    ];

    protected $dates = ['deleted_at'];
}
