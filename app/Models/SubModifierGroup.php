<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HandlesPrices;

class SubModifierGroup extends Model
{
    use HasFactory, SoftDeletes, HandlesPrices;

    protected $table = 'sub_modifier_groups';

    protected $fillable = [
        'modifier_group_id',
        'name',
        'status',
        'min_selection',
        'max_selection',
        'sequence_number'
    ];

    public function modifierGroup()
    {
        return $this->belongsTo(ModifierGroup::class, 'modifier_group_id');
    }

    public function subModifiers()
    {
        return $this->hasMany(SubModifier::class, 'submodifier_group_id')->orderBy('sequence_number');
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
