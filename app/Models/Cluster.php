<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cluster extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_id',
        'name',        // e.g. CLUSTER 01
        'd6_pond_id',
        'd9_pond_id',
        'd14_pond_id',
        'notes',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function pondD6()
    {
        return $this->belongsTo(Pond::class, 'd6_pond_id');
    }

    public function pondD9()
    {
        return $this->belongsTo(Pond::class, 'd9_pond_id');
    }

    public function pondD14()
    {
        return $this->belongsTo(Pond::class, 'd14_pond_id');
    }

    public function cycles()
    {
        return $this->hasMany(Cycle::class);
    }
}
