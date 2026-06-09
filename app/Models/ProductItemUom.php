<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ProductItemUom
 * @package App\Models
 * @author The Laminar
 */
class ProductItemUom extends Model
{
    use SoftDeletes;

    protected $table = 'product_item_uoms';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['product_item_id', 'uom_code', 'description', 'conversion_rate'];

    public function productItem()
    {
        return $this->belongsTo(ProductItem::class);
    }
}
