<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuNotification extends Model
{
    protected $fillable = [
        'raw_data'
    ];

    protected $casts = [
        'raw_data' => 'array'
    ];
} 