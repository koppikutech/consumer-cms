<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HandlesPrices;

class SubModifier extends Model
{
    use HasFactory, SoftDeletes, HandlesPrices;

    protected $table = 'sub_modifiers';

    protected $fillable = [
        'submodifier_group_id',
        'name',
        'price_adjustment',
        'status',
        'min_selection', 
        'max_selection', 
        'thumbnail', 
        'sequence_number'
    ];

    public function subModifierGroup()
    {
        return $this->belongsTo(SubModifierGroup::class, 'submodifier_group_id');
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
            ->orWhereDate('created_at', '=', date('Y-m-d', strtotime($search)));

            $q->orWhereHas('subModifierGroup', function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%');
            });
        });
    }
}
