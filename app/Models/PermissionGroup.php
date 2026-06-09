<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class PermissionGroup
 * @package App\Models
 * @author The Laminar
 */
class PermissionGroup extends Model
{
    use SoftDeletes;

    protected $table = 'permission_groups';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
    ];

    public function permissions() {
        return $this->hasMany('Spatie\Permission\Models\Permission', 'permission_group_id');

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
            $q->where('name', 'like', "%{$search}%")
                ->orWhereHas('permissions', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%");
            })
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
}