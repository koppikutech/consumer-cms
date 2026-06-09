<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ServicePeriod
 * @package App\Models
 * @author The Laminar
 */
class ServicePeriod extends Model
{
    use SoftDeletes;

    protected $table = 'service_periods';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'service_hours_id',
        'start_time',
        'end_time'
    ];

    public function serviceHours()
    {
        return $this->belongsTo(ServiceHour::class);
    }
}
