<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Order
 * @package App\Models
 * @author The Laminar
 */
class OrderItem extends Model
{
    use SoftDeletes;
    
    protected $guarded = [];
    
    protected $casts = [
        'modifiers' => 'array'
    ];
    
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
    
    public function product()
    {
        return $this->belongsTo('App\Models\ProductItem', 'item_code', 'code');
    }
    
    /**
     * Get voucher redemptions for this order item through the order
     */
    public function voucherRedemptions()
    {
        return $this->hasMany(\App\Models\ZQVoucherRedemption::class, 'order_id', 'order_id');
    }
    
    /**
     * Get item-level voucher redemption that affects this specific item
     */
    public function getItemVoucherRedemption()
    {
        // First try to find by JSON contains (for new format)
        $redemption = $this->voucherRedemptions()
            ->whereJsonContains('affected_items', ['item_code' => $this->item_code])
            ->with('voucher')
            ->first();
            
        if ($redemption) {
            return $redemption;
        }
        
        // Fallback: search through all redemptions for this order and check manually
        $allRedemptions = $this->voucherRedemptions()->with('voucher')->get();
        
        foreach ($allRedemptions as $redemption) {
            $affectedItems = $redemption->affected_items;
            
            // Handle JSON string format
            if (is_string($affectedItems)) {
                $decoded = json_decode($affectedItems, true);
                $affectedItems = is_array($decoded) ? $decoded : [];
            }
            
            // Check if this item is in the affected items
            if (is_array($affectedItems)) {
                foreach ($affectedItems as $affectedItem) {
                    if (isset($affectedItem['item_code']) && $affectedItem['item_code'] === $this->item_code) {
                        return $redemption;
                    }
                }
            }
        }
        
        return null;
    }
}