<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HandlesPrices;

/**
 * Class Modifier
 * @package App\Models
 * @author The Laminar
 */
class Modifier extends Model
{
    use SoftDeletes, HandlesPrices;

    protected $table = 'modifiers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'code',
        'title',
        'name',
        'modifier_group_id',
        'price_adjustment',
        'status',
        'min_selection',
        'max_selection',
        'thumbnail',
        'sequence_number'
    ];

    public function modifierGroup()
    {
        return $this->belongsTo(ModifierGroup::class);
    }

    public function subModifierGroups()
    {
        return $this->hasMany(SubModifierGroup::class, 'modifier_group_id')
            ->orderBy('sequence_number');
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
                ->orWhereHas('modifierGroup', function ($q2) use ($search) {
                    $q2->where('name', 'like', "%{$search}%");
            })
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));
        });
    }
}
