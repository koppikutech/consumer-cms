<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OTPLogin extends Model
{
    use SoftDeletes;

    protected $table = 'otp_login';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'phone_number',
        'otp_code',
        'session_token',
        'expires_at',
    ];
}
