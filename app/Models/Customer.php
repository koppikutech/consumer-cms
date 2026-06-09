<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Customer
 * @package App\Models
 * @author The Laminar
 */
class Customer extends Model
{
    use SoftDeletes;

    protected $table = 'customers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'crm_id',
        'first_name',
        'middle_name',
        'last_name',
        'address1',
        'address2',
        'address3',
        'city',
        'postal_code',
        'country_code',
        'state_code',
        'email',
        'date_of_birth',
        'mobile_no',
        'ref_no',
        'latitude',
        'longitude',
        'current_loc_code',
        'distance_km',
        'remarks',
        'is_active',
        'is_voted',
        'cashback_reward_points',
        'cashback_prev_reward_points',
        'advocado_active_voucher_id',
    ];

    function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    //connection on Location
    public function currentLocation()
    {
        return $this->hasOne(Location::class, 'loc_code', 'current_loc_code');
    }

    public function activeVoucher()
    {
        return $this->hasOne(AdvocadoVouchers::class, 'campaign_id', 'advocado_active_voucher_id');
    }

    public function welcomeVoucherTransactions()
    {
        return $this->hasMany(WelcomeVoucherTransaction::class);
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('crm_id', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('mobile_no', 'like', "%{$search}%")
                ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
}