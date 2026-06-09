<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ProductItem
 * @package App\Models
 * @author The Laminar
 */
class BannerImage extends Model
{
    use SoftDeletes;

    protected $table = 'banner_images';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name','content','slug','banner_image','file','is_new','footer_note','product_id','order_number', 'is_active'];


    public function product()
    {
        return $this->hasOne(ProductItem::class, 'id', 'product_id');
    }

}
