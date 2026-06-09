<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ProductItemImage
 * @package App\Models
 * @author The Laminar
 */
class ProductItemImage extends Model
{
    use SoftDeletes;

    protected $table = 'product_item_images';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['product_item_id', 'image_url'];

    public function productItem()
    {
        return $this->belongsTo(ProductItem::class);
    }
}
