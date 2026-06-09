<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class MenuSet
 * @package App\Models
 * @author The Laminar
 */
class MenuSet extends Model
{
    use SoftDeletes;

    protected $table = 'menu_sets';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name', 'description', 'status', 'menu_type', 'sequence_no', 'serv_hours', 'location_id'];

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class)->orderBy('sequence_number');
    }

    public function serviceHours()
    {
        return $this->hasMany(ServiceHour::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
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
            ->orWhere('name',  'like', "%{$search}%")
            ->orWhere('description',  'like', "%{$search}%")
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));

            $q->orWhereHas('location', function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                      ->orWhere('city', 'like', '%' . $search . '%')
                      ->orWhere('postal_code', 'like', '%' . $search . '%');
            });
        });
    }
}
