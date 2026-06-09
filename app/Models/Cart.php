<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Class Cart
 * @package App\Models
 * @author The Laminar
 */
class Cart extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'carts';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [ 
        'user_id',
        'item_code',
        'item_title',
        'quantity',
        'base_price',
        'total_price',
        'total_price_non_discounted',
        'modifier_hash',
        'item_type',
        'redeem_id',
        'voucher_id',
        'discount_code',
        'saved_discount_code',
        'discount_type',
        'discount_amount',
        'discounted_price',
        'item_voucher_id',
        'item_discount_code',
        'item_saved_discount_code',
        'item_discount_type',
        'item_discount_amount',
        'item_discounted_price',
        'item_unavailable'
    ];

    protected $with = ['modifiers', 'product.images'];

    protected $appends = ['thumbnail'];

    public function modifiers()
    {
        return $this->hasMany(CartModifier::class);
    }

    public function product()
    {
        return $this->belongsTo(ProductItem::class, 'item_code', 'code');
    }

    public function getThumbnailAttribute()
    {
        return $this->product?->images->first()?->image_url ?? null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function voucher()
    {
        return $this->belongsTo(ZQVoucher::class, 'voucher_id');
    }

    public function item_voucher()
    {
        return $this->belongsTo(ZQVoucher::class, 'item_voucher_id');
    }

    public function getDiscountAmountAttribute($value)
    {
        // The discount_amount is stored in RM (dollars), not cents
        $originalDiscountAmount = $value;
        
        // If there's a voucher with a maximum discount cap, enforce it
        if ($this->voucher_id && $originalDiscountAmount > 0) {
            $voucher = $this->voucher;
            
            if ($voucher && $voucher->max_discount_amount > 0) {
                // Both values are in RM, so we can compare directly
                $maxDiscountRM = $voucher->max_discount_amount;
                
                // If the discount exceeds the cap, reduce it to the cap
                if ($originalDiscountAmount > $maxDiscountRM) {
                    \Log::critical("Cart model: Enforcing maximum discount cap", [
                        'cart_id' => $this->id,
                        'item_title' => $this->item_title,
                        'original_discount_rm' => $originalDiscountAmount,
                        'max_discount_rm' => $maxDiscountRM,
                        'capped_discount' => $maxDiscountRM,
                        'voucher_code' => $voucher->code
                    ]);
                    
                    return number_format($maxDiscountRM, 2, '.', '');
                }
            }
        }
        
        // Return the value formatted to 2 decimal places without rounding
        return number_format($originalDiscountAmount, 2, '.', '');
    }

    public function getItemDiscountAmountAttribute($value)
    {
        // The discount_amount is stored in RM (dollars), not cents
        $originalDiscountAmount = $value;
        
        // If there's a voucher with a maximum discount cap, enforce it
        if ($this->item_voucher_id && $originalDiscountAmount > 0) {
            $voucher = $this->item_voucher;
            
            if ($voucher && $voucher->max_discount_amount > 0) {
                // Both values are in RM, so we can compare directly
                $maxDiscountRM = $voucher->max_discount_amount;
                
                // If the discount exceeds the cap, reduce it to the cap
                if ($originalDiscountAmount > $maxDiscountRM) {
                    \Log::critical("Cart model: Enforcing maximum discount cap", [
                        'cart_id' => $this->id,
                        'item_title' => $this->item_title,
                        'original_discount_rm' => $originalDiscountAmount,
                        'max_discount_rm' => $maxDiscountRM,
                        'capped_discount' => $maxDiscountRM,
                        'voucher_code' => $voucher->code
                    ]);
                    
                    return number_format($maxDiscountRM, 2, '.', '');
                }
            }
        }
        
        // Return the value formatted to 2 decimal places without rounding
        return number_format($originalDiscountAmount, 2, '.', '');
    }

    public function getDiscountedPriceAttribute($value)
    {
        // If there's a stored value, use it
        if ($value !== null) {
            return number_format($value, 2, '.', '');
        }
        
        // If there's a discount amount, calculate the discounted price
        if ($this->attributes['discount_amount'] > 0) {
            // Use the accessor method to get the possibly capped discount amount
            $discountAmount = $this->discount_amount;
            
            // Both values are in RM, so we can subtract directly
            $discountedPrice = $this->total_price_non_discounted - $discountAmount;
            
            return number_format($discountedPrice, 2, '.', '');
        }
        
        // If there's no discount, return the total price
        return number_format($this->total_price_non_discounted, 2, '.', '');
    }

    public function getItemDiscountedPriceAttribute($value)
    {
        // If there's a stored value, use it
        if ($value !== null) {
            return number_format($value, 2, '.', '');
        }

        // If there's a discount amount, calculate the discounted price
        if ($this->attributes['item_discount_amount'] > 0) {
            // Use the accessor method to get the possibly capped discount amount
            $discountAmount = $this->item_discount_amount;
            
            // Both values are in RM, so we can subtract directly
            $discountedPrice = $this->total_price_non_discounted - $discountAmount;
            
            return number_format($discountedPrice, 2, '.', '');
        }

        // If there's no discount, return the total price
        return number_format($this->total_price_non_discounted, 2, '.', '');
    }
}