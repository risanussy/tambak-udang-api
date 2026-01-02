<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sampling extends Model
{
    use HasFactory;

    protected $fillable = [
        'cycle_id',
        'pond_id',
        'sampled_at',
        'sample_count_ekor',
        'sample_weight_g_total',
        'abw_g',
        'size_ekor_per_kg',
        'adg_g_per_day',
        'doc',
        'biomass_kg',
        'carrying_capacity_kg_m3',
        'notes',
    ];

    protected $casts = [
        'sampled_at' => 'datetime',
        'sample_count_ekor' => 'integer',
        'sample_weight_g_total' => 'float',
        'abw_g' => 'float',
        'size_ekor_per_kg' => 'float',
        'adg_g_per_day' => 'float',
        'doc' => 'integer',
        'biomass_kg' => 'float',
        'carrying_capacity_kg_m3' => 'float',
    ];

    public function cycle()
    {
        return $this->belongsTo(Cycle::class);
    }

    public function pond()
    {
        return $this->belongsTo(Pond::class);
    }
}
