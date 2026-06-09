<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderActivityLog extends Model
{
    protected $table = 'order_activity_logs';

    protected $fillable = [
        'order_ref_id',
        'previous_status',
        'new_status',
        'remarks',
        'additional_data'
    ];

    protected $casts = [
        'additional_data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Get the order that owns the activity log
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_ref_id', 'order_ref_id');
    }
} 