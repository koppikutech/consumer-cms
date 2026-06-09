<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocationServiceHour extends Model
{
    //

    protected $table = 'location_service_hours';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'location_id',

        'mon_operatinghrs',
        'mon_starttime',
        'mon_endtime',
            
        'tue_operatinghrs',
        'tue_starttime',
        'tue_endtime',
            
        'wed_operatinghrs',
        'wed_starttime',
        'wed_endtime',
            
        'thurs_operatinghrs', 
        'thurs_starttime',
        'thurs_endtime',
            
        'fri_operatinghrs',
        'fri_starttime',
        'fri_endtime',
    
        'sat_operatinghrs',
        'sat_starttime',
        'sat_endtime',
    
        'sun_operatinghrs',
        'sun_starttime',
        'sun_endtime',
    
        'hol_operatinghrs',
        'hol_starttime',
        'hol_endtime',
    ];

}
