<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZVoucherType extends Model
{
    protected $table = 'z_voucher_types';

    protected $fillable = [
        'VchTypCode',
        'VchTypDesc',
        'ApplyMethod',
        'ValueType',
        'DefVchValue',
        'InterfaceCode',
        'CreatedDate',
        'LastRevDate'
    ];

    protected $dates = [
        'CreatedDate',
        'LastRevDate'
    ];

    public function vouchers()
    {
        return $this->hasMany(ZVoucher::class, 'VchTypCode', 'VchTypCode');
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }
        return $query->where(function ($q) use ($search) {
            $q->where('VchTypCode', 'like', "%{$search}%")
            ->orWhere('VchTypDesc', 'like', "%{$search}%")
            ->orWhere('ApplyMethod', 'like', "%{$search}%")
            ->orWhere('ValueType', 'like', "%{$search}%")
            ->orWhere('DefVchValue', 'like', "%{$search}%")
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)))
            ->orWhereDate('LastRevDate', '=', date('Y-m-d', strtotime($search)));
        });
    }
} 