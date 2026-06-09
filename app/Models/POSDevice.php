<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class POSDevice
 * @package App\Models
 * @author The Laminar
 */
class POSDevice extends Model
{
    use SoftDeletes;

    protected $table = 'pos_devices';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'location_id',
        'device_code',
        'description',
        'is_active',
    ];

    public function location()
    {
        return $this->belongsTo('App\Models\Location', 'location_id');
    }
}