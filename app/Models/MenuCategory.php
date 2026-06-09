<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class MenuCategory
 * @package App\Models
 * @author The Laminar
 */
class MenuCategory extends Model
{
    use SoftDeletes;

    protected $table = 'menu_categories';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['menu_set_id', 'code', 'default_icon', 'title', 'icon', 'sequence_number', 'status'];

    public function menuSet()
    {
        return $this->belongsTo(MenuSet::class);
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
            $q->where('title', 'like', "%{$search}%")
                ->orWhere('status', $status)
                ->orWhereHas('menuSet', function ($q2) use ($search) {
                $q2->where('name', 'like', "%{$search}%")
                    ->orWhereHas('location', function ($q3) use ($search) {
                        $q3->where('name', 'like', "%{$search}%");
                    });
            })
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }

}