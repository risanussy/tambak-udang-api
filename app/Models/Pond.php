<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pond extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_id',
        'code',          // e.g. D6-01
        'type',          // D6 / D9 / D14
        'diameter_m',
        'volume_m3',     // IMPORTANT for carrying capacity
        'water_height_m',
        'area_m2',
        'notes',
    ];

    protected $casts = [
        'diameter_m' => 'float',
        'volume_m3' => 'float',
        'water_height_m' => 'float',
        'area_m2' => 'float',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function samplings()
    {
        return $this->hasMany(Sampling::class);
    }

    public function cycles()
    {
        return $this->hasMany(Cycle::class, 'current_pond_id');
    }
}
