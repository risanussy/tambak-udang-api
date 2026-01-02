<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cycle;
use App\Models\Pond;
use Illuminate\Http\Request;

class CycleController extends Controller
{
    public function index()
    {
        return response()->json(
            Cycle::with(['cluster.module','currentPond','latestSampling'])
                ->orderByDesc('id')
                ->get()
                ->map(function ($c) {
                    return [
                        'id' => $c->id,
                        'cycle_no' => $c->cycle_no,
                        'status' => $c->status,
                        'start_date' => $c->start_date,
                        'doc' => $c->doc,
                        'module' => optional(optional($c->cluster)->module)->code,
                        'cluster' => optional($c->cluster)->name,
                        'pond' => optional($c->currentPond)->code,
                        'volume_m3' => optional($c->currentPond)->volume_m3,
                        'biomass_kg' => optional($c->latestSampling)->biomass_kg,
                        'carrying_capacity_kg_m3' => $c->carrying_capacity,
                    ];
                })
        );
    }

    public function show(Cycle $cycle)
    {
        $cycle->load(['cluster.module','currentPond','samplings' => function ($q) {
            $q->orderByDesc('sampled_at');
        }]);

        return response()->json([
            'cycle' => $cycle,
            'carrying_capacity_kg_m3' => $cycle->carrying_capacity,
        ]);
    }

    /**
     * Create a cycle (initial tebar benur).
     * Assumption: cycles start at D6 pond in the cluster.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'cluster_id' => ['required','exists:clusters,id'],
            'cycle_no' => ['required','integer','min:1'],
            'start_date' => ['required','date'],
            'seed_qty' => ['required','integer','min:1'],
            'seed_abw_g' => ['nullable','numeric','min:0.0001'],
            'current_pond_id' => ['required','exists:ponds,id'],
            'notes' => ['nullable','string'],
        ]);

        $pond = Pond::findOrFail($data['current_pond_id']);

        $cycle = Cycle::create([
            'cluster_id' => $data['cluster_id'],
            'cycle_no' => $data['cycle_no'],
            'status' => 'on_progress',
            'start_date' => $data['start_date'],
            'seed_qty' => $data['seed_qty'],
            'seed_abw_g' => $data['seed_abw_g'] ?? 0.01,
            'current_pond_id' => $pond->id,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['message' => 'Cycle created', 'cycle' => $cycle], 201);
    }
}
