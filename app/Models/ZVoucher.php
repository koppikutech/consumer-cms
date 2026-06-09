<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZVoucher extends Model
{
    protected $table = 'z_vouchers';

    protected $fillable = [
        'VoucherNo',
        'BarcodeNo',
        'VchTypCode',
        'EffectiveDate',
        'ExpiryDate',
        'ApplyMethod',
        'ValueType',
        'VchValue',
        'StatusFlag',
        'Remarks',
        'CreatedDate',
        'LastRevDate'
    ];

    protected $dates = [
        'EffectiveDate',
        'ExpiryDate',
        'CreatedDate',
        'LastRevDate'
    ];

    public function voucherType()
    {
        return $this->belongsTo(ZVoucherType::class, 'VchTypCode', 'VchTypCode');
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('VoucherNo', 'like', "%{$search}%")
                ->orWhere('EffectiveDate', 'like', "%{$search}%")
                ->orWhere('LastRevDate', 'like', "%{$search}%")
                ->orWhere('ExpiryDate', 'like', "%{$search}%")
                ->orWhere('VchValue', 'like', "%{$search}%")
                ->orWhere('StatusFlag', 'like', "%{$search}%")
                ->orWhereHas('voucherType', function ($q2) use ($search) {
                    $q2->where('VchTypCode', 'like', "%{$search}%");
            })
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
} 