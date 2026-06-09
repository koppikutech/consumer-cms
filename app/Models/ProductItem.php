<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ProductItem
 * @package App\Models
 * @author The Laminar
 */
class ProductItem extends Model
{
    use SoftDeletes;

    protected $table = 'product_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['zeoniq_item_id', 'code', 'name', 'description', 'status'];

    public function prices()
    {
        return $this->hasMany(ProductItemPrice::class);
    }

    public function uoms()
    {
        return $this->hasMany(ProductItemUom::class);
    }

    /**
     * Get the product's image.
     */
    public function images()
    {
        return $this->hasMany(ProductItemImage::class);
    }

    /**
     * Get the menu items for the product.
     */
    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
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
            $q->where('name', 'like', "%{$search}%")
            ->orWhere('code', 'like', "%{$search}%")
            ->orWhere('description', 'like', "%{$search}%")
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
}
