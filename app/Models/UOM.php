<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class UOM
 * @package App\Models
 * @author The Laminar
 */
class UOM extends Model
{
    use SoftDeletes;

    protected $table = 'uoms';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['code', 'name'];

}
