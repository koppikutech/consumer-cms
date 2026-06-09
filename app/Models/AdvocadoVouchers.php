<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvocadoVouchers extends Model
{
    protected $fillable = [
        'zdiscount_id',
        'campaign_id',
        'is_welcome_voucher',
        'quantity',
        'item_name',
        'item_price',
        'voucher_type',
        'voucher_value',
        'type',
        'name',
        'description',
        'start_date',
        'end_date',
        'days_to_expire',
        'expiry_date',
        'currency',
        'authentication',
        'user_claim_limit',
        'enabled_outlets',
        'category',
        'top_up',
        'ext_sku_mapping',
        'ext_product_category'
    ];

    protected $casts = [
        'item_price' => 'decimal:2',
        'voucher_value' => 'decimal:2',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'expiry_date' => 'datetime',
        'enabled_outlets' => 'json',
        'top_up' => 'array',
        'ext_sku_mapping' => 'json',
        'ext_product_category' => 'json'
    ];


    public function zdiscount()
    {
        return $this->belongsTo(ZDiscount::class, 'zdiscount_id', 'id');
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }
        
        return $query->where(function ($q) use ($search) {
            $q->where('item_name', 'like', "%{$search}%")
            ->orWhere('description', 'like', "%{$search}%")
            ->orWhere('campaign_id', 'like', "%{$search}%")
            ->orWhere('name', 'like', "%{$search}%")
            ->orWhere('days_to_expire', 'like', "%{$search}%")
            ->orWhere('currency', 'like', "%{$search}%")
                ->orWhereHas('zdiscount', function ($q2) use ($search) {
                    $q2->where('disc_code', 'like', "%{$search}%")
                    ->orWhere('disc_desc', 'like', "%{$search}%");
                });

            // If search is a valid full date
            if (strtotime($search)) {
                $date = date('Y-m-d', strtotime($search));
                $q->orWhereDate('start_date', '=', $date)
                ->orWhereDate('end_date', '=', $date);
            }

            // If search matches a month (e.g., Oct, October)
            $months = [
                'jan' => '01', 'feb' => '02', 'mar' => '03', 'apr' => '04',
                'may' => '05', 'jun' => '06', 'jul' => '07', 'aug' => '08',
                'sep' => '09', 'oct' => '10', 'nov' => '11', 'dec' => '12'
            ];
            foreach ($months as $abbr => $num) {
                if (stripos($search, $abbr) === 0) {
                    $q->orWhereMonth('start_date', $num)
                    ->orWhereMonth('end_date', $num);
                    break;
                }
            }

        });
    }
} 