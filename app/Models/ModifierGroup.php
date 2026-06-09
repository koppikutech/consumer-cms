<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HandlesPrices;

/**
 * Class ModifierGroup
 * @package App\Models
 * @author The Laminar
 */
class ModifierGroup extends Model
{
    use SoftDeletes;
    use HandlesPrices;

    protected $table = 'modifier_groups';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'code',
        'title',
        'name',
        'menu_item_id',
        'status',
        'min_selection',
        'max_selection',
        'sequence_number'
    ];

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function modifiers()
    {
        return $this->hasMany(Modifier::class)->orderBy('sequence_number');
    }

    public function subModifierGroups()
    {
        return $this->hasMany(SubModifierGroup::class, 'modifier_group_id')->orderBy('sequence_number');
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
                ->orWhere('status', $status)
                ->orWhereHas('menuItem', function ($q2) use ($search) {
                $q2->whereHas('productItem', function ($q3) use ($search) {
                        $q3->where('name', 'like', "%{$search}%");
                    });
            })
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
    
}
