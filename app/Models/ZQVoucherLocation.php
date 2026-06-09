<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ZQVoucherLocation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'zq_voucher_locations';
    protected $fillable = [
        'voucher_id',
        'location_type',
        'location_id',
        'state_code'
    ];

    protected $visible = [
        'id',
        'voucher_id',
        'location_type',
        'location_id',
        'state_code'
    ];

    public function voucher()
    {
        return $this->belongsTo(ZQVoucher::class, 'voucher_id');
    }
}