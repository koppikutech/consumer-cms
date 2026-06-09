<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class CartModifier
 * @package App\Models
 * @author The Laminar
 */
class CartModifier extends Model
{
    use SoftDeletes;

    protected $table = 'cart_modifiers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'cart_id',
        'modifier_group_code',
        'modifier_group_title',
        'modifier_code',
        'modifier_title',
        'modifier_before_redeem',
        'price'
    ];

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function subModifiers()
    {
        return $this->hasMany(CartSubModifier::class);
    }
}