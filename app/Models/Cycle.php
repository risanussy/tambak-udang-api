<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'cluster_id',
        'cycle_no',           // e.g. 1,2,3 ... (SIKLUS 001 dst)
        'status',             // on_progress / harvested
        'start_date',         // start culture (DOC 1)
        'current_pond_id',    // pond where cycle currently lives (changes on transfer)
        'seed_qty',           // tebar benur (ekor)
        'seed_abw_g',         // default 0.01 (PL-10)
        'notes',
    ];

    protected $casts = [
        'cycle_no' => 'integer',
        'start_date' => 'date:Y-m-d',
        'seed_qty' => 'integer',
        'seed_abw_g' => 'float',
    ];

    public function cluster()
    {
        return $this->belongsTo(Cluster::class);
    }

    public function currentPond()
    {
        return $this->belongsTo(Pond::class, 'current_pond_id');
    }

    public function samplings()
    {
        return $this->hasMany(Sampling::class);
    }

    /**
     * Current DOC (Date Of Culture) based on start_date.
     */
    public function getDocAttribute(): ?int
    {
        if (!$this->start_date) return null;
        return Carbon::parse($this->start_date)->diffInDays(Carbon::today()) + 1;
    }

    /**
     * Latest biomass (kg) from last sampling.
     */
    public function latestSampling()
    {
        return $this->hasOne(Sampling::class)->latestOfMany('sampled_at');
    }

    /**
     * Carrying capacity (kg/m3) = Biomass (kg) / Volume (m3)
     * NOTE: This is derived, not stored.
     */
    public function getCarryingCapacityAttribute(): ?float
    {
        $pond = $this->currentPond;
        if (!$pond || !$pond->volume_m3 || $pond->volume_m3 <= 0) return null;

        $sampling = $this->latestSampling()->first();
        if (!$sampling || $sampling->biomass_kg === null) return null;

        return round($sampling->biomass_kg / $pond->volume_m3, 3);
    }
}
