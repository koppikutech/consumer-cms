<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ProductItemPrice
 * @package App\Models
 * @author The Laminar
 */
class ProductItemPrice extends Model
{
    use SoftDeletes;

    protected $table = 'product_item_prices';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['product_item_id', 'uom_id', 'price'];

    public function productItem()
    {
        return $this->belongsTo(ProductItem::class);
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class);
    }
}
