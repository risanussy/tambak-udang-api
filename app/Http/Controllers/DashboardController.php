<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cycle;
use App\Models\Pond;

class DashboardController extends Controller
{
    /**
     * Dashboard summary:
     * - total ponds
     * - ponds by type
     * - on-progress cycles
     * - carrying capacity per pond (latest)
     */
    public function summary()
    {
        $ponds = Pond::with(['module'])->get();
        $onProgressCycles = Cycle::with(['currentPond', 'cluster.module'])
            ->where('status', 'on_progress')
            ->with('latestSampling')
            ->get();

        $pondTypeCounts = [
            'D6' => $ponds->where('type', 'D6')->count(),
            'D9' => $ponds->where('type', 'D9')->count(),
            'D14' => $ponds->where('type', 'D14')->count(),
        ];

        $capacityList = $onProgressCycles->map(function ($c) {
            return [
                'cycle_id' => $c->id,
                'cycle_no' => $c->cycle_no,
                'module' => optional(optional($c->cluster)->module)->code,
                'cluster' => optional($c->cluster)->name,
                'pond' => optional($c->currentPond)->code,
                'volume_m3' => optional($c->currentPond)->volume_m3,
                'biomass_kg' => optional($c->latestSampling)->biomass_kg,
                'carrying_capacity_kg_m3' => $c->carrying_capacity,
                'doc' => $c->doc,
            ];
        });

        return response()->json([
            'pond_total' => $ponds->count(),
            'pond_by_type' => $pondTypeCounts,
            'cycles_on_progress' => $onProgressCycles->count(),
            'carrying_capacity' => $capacityList,
        ]);
    }
}
