<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ServiceHour
 * @package App\Models
 * @author The Laminar
 */
class ServiceHour extends Model
{
    use SoftDeletes;

    protected $table = 'service_hours';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'menu_set_id',
        'day_of_week',
        'period_type'
    ];

    public function servicePeriods()
    {
        return $this->hasMany(ServicePeriod::class);
    }

    public function menuSet()
    {
        return $this->belongsTo(MenuSet::class);
    }
}
