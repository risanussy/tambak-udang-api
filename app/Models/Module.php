<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',        // e.g. M01
        'name',
        'location',
        'notes',
    ];

    public function ponds()
    {
        return $this->hasMany(Pond::class);
    }

    public function clusters()
    {
        return $this->hasMany(Cluster::class);
    }
}
