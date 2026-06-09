<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class ZQVoucher extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'zq_vouchers';
    
    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'min_discount_amount',
        'is_stackable',
        'usage_limit',
        'start_date',
        'end_date',
        'status',
        'apply_order',
        'source_flag',
        'apply_method', 
        'disc_method',
        'base_flag',
        'member_flag',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'min_discount_amount' => 'decimal:2',
        'usage_limit' => 'integer',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    // Add these constants for better code readability
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_EXPIRED = 'expired';

    const DISCOUNT_TYPE_FIXED = 'fixed';
    const DISCOUNT_TYPE_PERCENTAGE = 'percentage';

    const APPLY_ORDER_HIGH_TO_LOW = 'highest_to_lowest';
    const APPLY_ORDER_LOW_TO_HIGH = 'lowest_to_highest';

    public function products()
    {
        return $this->hasMany(ZQVoucherProduct::class, 'voucher_id');
    }

    public function locations()
    {
        return $this->hasMany(ZQVoucherLocation::class, 'voucher_id');
    }

    public function redemptions()
    {
        return $this->hasMany(ZQVoucherRedemption::class, 'voucher_id');
    }

    // Get the original Zeoniq voucher
    public function zVoucher()
    {
        return $this->belongsTo(ZVoucher::class, 'code', 'VoucherNo');
    }

    // Get the z_discount record using the voucher code
    public function zDiscount()
    {
        return $this->belongsTo(ZDiscount::class, 'code', 'disc_code');
    }

    // Add these methods
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE 
            && (!$this->start_date || $this->start_date <= now())
            && (!$this->end_date || $this->end_date >= now());
    }

    public function hasReachedUsageLimit()
    {
        if (!$this->usage_limit) {
            return false;
        }
        return $this->redemptions()->count() >= $this->usage_limit;
    }

    public function hasUserRedeemedBefore($userId)
    {
        return $this->redemptions()
            ->where('user_id', $userId)
            ->exists();
    }

    public function calculateDiscount($subtotal)
    {
        if ($this->discount_type === self::DISCOUNT_TYPE_FIXED) {
            return min($this->discount_value, $subtotal);
        }

        $discountAmount = ($subtotal * $this->discount_value) / 100;
        if ($this->max_discount_amount) {
            return min($discountAmount, $this->max_discount_amount);
        }

        return $discountAmount;
    }

    public function isValidForProducts(array $productIds)
    {
        // If no specific products are set, voucher is valid for all products
        if ($this->products()->count() === 0) {
            return true;
        }

        $validProductIds = $this->products()->pluck('product_id')->toArray();
        return !empty(array_intersect($productIds, $validProductIds));
    }

    public function isValidForLocation($locationId, $locationType)
    {
        // If no specific locations are set, voucher is valid for all locations
        if ($this->locations()->count() === 0) {
            return true;
        }

        return $this->locations()
            ->where('location_id', $locationId)
            ->where('location_type', $locationType)
            ->exists();
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::created(function ($model) {
            Log::info('Created voucher rule', ['code' => $model->code, 'id' => $model->id]);
        });

        static::updated(function ($model) {
            Log::info('Updated voucher rule', ['code' => $model->code, 'id' => $model->id]);
        });

        static::deleted(function ($model) {
            Log::info('Deleted voucher rule', ['code' => $model->code, 'id' => $model->id]);
        });
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('code', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('apply_method', 'like', "%{$search}%")
                ->orWhere('disc_method', 'like', "%{$search}%")
                ->orWhere('status', 'like', "%{$search}%");
        });
    }
}