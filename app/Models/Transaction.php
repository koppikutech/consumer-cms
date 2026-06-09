<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'reference_number',
        'amount',
        'customer_name',
        'customer_email',
        'customer_phone',
        'status',
        'curlec_collection_id',
        'order_response_id',
        'payment_response_id',
        'order_response_json',
        'payment_response_json',
        'room_service_spot_id',
        'room_service_time',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'order_response_json' => 'array',
        'payment_response_json' => 'array',
    ];
}