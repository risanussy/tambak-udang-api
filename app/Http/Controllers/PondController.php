<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pond;
use Illuminate\Http\Request;

class PondController extends Controller
{
    public function index()
    {
        return response()->json(
            Pond::with('module')->orderBy('type')->orderBy('code')->get()
        );
    }

    public function show(Pond $pond)
    {
        // Latest cycle running in this pond (if any)
        $cycle = $pond->cycles()
            ->where('status', 'on_progress')
            ->with(['cluster.module', 'latestSampling'])
            ->latest('id')
            ->first();

        return response()->json([
            'pond' => $pond->load('module'),
            'active_cycle' => $cycle ? [
                'id' => $cycle->id,
                'cycle_no' => $cycle->cycle_no,
                'status' => $cycle->status,
                'start_date' => $cycle->start_date,
                'doc' => $cycle->doc,
                'seed_qty' => $cycle->seed_qty,
                'latest_biomass_kg' => optional($cycle->latestSampling)->biomass_kg,
                'carrying_capacity_kg_m3' => $cycle->carrying_capacity,
            ] : null,
        ]);
    }
}
