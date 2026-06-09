<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class CartSubModifier
 * @package App\Models
 * @author The Laminar
 */
class CartSubModifier extends Model
{
    use SoftDeletes;

    protected $table = 'cart_sub_modifiers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'cart_modifier_id',
        'sub_modifier_group_code',
        'sub_modifier_group_title',
        'sub_modifier_code',
        'sub_modifier_title',
        'price'
    ];

    public function cartModifier()
    {
        return $this->belongsTo(CartModifier::class);
    }
}