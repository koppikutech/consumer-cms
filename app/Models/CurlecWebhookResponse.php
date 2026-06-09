<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurlecWebhookResponse extends Model
{
    protected $table = 'curlec_webhook_responses';

    protected $fillable = [
        'entity',
        'account_id',
        'event',
        'event_hash',
        'contains',
        'payload',
        'payment_id',
        'order_id',
        'amount',
        'currency',
        'status',
        'method',
        'notes'
    ];

    protected $casts = [
        'contains' => 'array',
        'payload' => 'array',
        'notes' => 'array'
    ];
} 