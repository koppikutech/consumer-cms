<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HandlesPrices;

/**
 * Class MenuItem
 * @package App\Models
 * @author The Laminar
 */
class MenuItem extends Model
{
    use SoftDeletes;
    use HandlesPrices;

    protected $table = 'menu_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['menu_set_id', 'product_item_id', 'status', 'base_price', 'thumbnail', 'sequence_number'];

    public function menuSet()
    {
        return $this->belongsTo(MenuSet::class);
    }

    public function productItem()
    {
        return $this->belongsTo(ProductItem::class);
    }

    public function modifierGroups()
    {
        return $this->hasMany(ModifierGroup::class)->orderBy('sequence_number');
    }
    
    public function category()
    {
        return $this->belongsTo(MenuCategory::class);
    }

    public function modifiers()
    {
        return $this->hasMany(Modifier::class);
    }

    public function scopeSearch($query, $search)
    {
        if (!$search) {
            return $query;
        }
        $status = '';
        if($search === 'available') {
            $status = 'A';
        }else if($search === 'unavailable') {
            $status = 'U';
        }

        return $query->where(function ($q) use ($search, $status) {
            $q->where('status', $status)
                ->orWhereHas('menuSet', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('productItem', function ($q3) use ($search) {
                    $q3->where('name', 'like', "%{$search}%");
                })
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
}
