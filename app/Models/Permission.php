<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{   
    protected $table = 'permissions';

    public function permissionGroup()
    {
        return $this->belongsTo(PermissionGroup::class);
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
                ->orWhereHas('permissionGroup', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%");
            })
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
}
