<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Order
 * @package App\Models
 * @author The Laminar
 */
class Order extends Model
{
    use SoftDeletes;
    protected $guarded = [];
    
    protected $fillable = [
        'user_id',
        'order_ref_id',
        'loc_code',
        'order_type_code',
        'status_flag',
        'order_time',
        'req_time',
        'remarks',
        'customer_name',
        'customer_mobile',
        'customer_email',
        'customer_address1',
        'customer_address2',
        'customer_city',
        'customer_postal',
        'subtotal',
        'delivery_amount',
        'adjustment_amount',
        'tax_amount',
        'total_amount',
        'zeoniq_response',
        'zeoniq_ref_id',
        'razorpay_ref_id',
        'room_service_spot_id',
    ];
    
    protected $casts = [
        'order_time' => 'datetime',
        'req_time' => 'datetime',
        'zeoniq_response' => 'array'
    ];
    
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getOrderTypeNameAttribute()
    {
        return match($this->order_type_code) {
            '0' => 'Takeaway',
            '1' => 'Dine In',
            'P' => 'Pickup',
            'D' => 'Delivery',
            default => $this->order_type_code,
        };
    }

    /**
     * Get the activity logs for the order
     */
    public function activityLogs()
    {
        return $this->hasMany(OrderActivityLog::class, 'order_ref_id', 'order_ref_id');
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) return $query;
    
        $type = strtolower($search) === 'pickup' ? 'P' : $search;
    
        return $query->where(function ($q) use ($search, $type) {
            $q->where('zeoniq_ref_id', 'like', "%{$search}%")
              ->orWhere('loc_code', 'like', "%{$search}%")
              ->orWhere('order_type_code', 'like', "%{$type}%")
              ->orWhere('customer_name', 'like', "%{$search}%")
              ->orWhere('customer_mobile', 'like', "%{$search}%")
              ->orWhere('total_amount', 'like', "%{$search}%")
              ->orWhereDate('order_time', '=', date('Y-m-d', strtotime($search)));
        });
    }
    
}