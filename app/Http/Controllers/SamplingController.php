<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cycle;
use App\Models\Pond;
use App\Models\Sampling;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SamplingController extends Controller
{
    public function indexByCycle(Cycle $cycle)
    {
        return response()->json(
            $cycle->samplings()->with('pond')->orderByDesc('sampled_at')->get()
        );
    }

    /**
     * Store sampling result.
     * Auto-calc: ABW, Size, ADG, Biomass, DOC, Carrying Capacity.
     *
     * Carrying Capacity (kg/m3) = Biomass (kg) / Pond Volume (m3)
     * Example from business rule:
     * biomass 300 kg, pond volume 28 m3 => 300/28 = 10.7 kg/m3
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'cycle_id' => ['required','exists:cycles,id'],
            'pond_id' => ['required','exists:ponds,id'],
            'sampled_at' => ['required','date'],
            'sample_count_ekor' => ['required','integer','min:1'],
            'sample_weight_g_total' => ['required','numeric','min:0.01'],
            'notes' => ['nullable','string'],
        ]);

        /** @var Cycle $cycle */
        $cycle = Cycle::findOrFail($data['cycle_id']);
        /** @var Pond $pond */
        $pond = Pond::findOrFail($data['pond_id']);

        // ABW (gram/ekor)
        $abw = $data['sample_weight_g_total'] / $data['sample_count_ekor'];

        // Size (ekor/kg) = 1000 gram / ABW (gram/ekor)
        $size = $abw > 0 ? (1000 / $abw) : null;

        // DOC: days since start_date (DOC-001 at start_date)
        $doc = null;
        if ($cycle->start_date) {
            $doc = Carbon::parse($cycle->start_date)->diffInDays(Carbon::parse($data['sampled_at'])) + 1;
        }

        // ADG: (ABW now - ABW prev) / day_diff
        $prev = Sampling::where('cycle_id', $cycle->id)->orderByDesc('sampled_at')->first();
        $adg = null;

        if ($prev) {
            $dayDiff = max(1, Carbon::parse($prev->sampled_at)->diffInDays(Carbon::parse($data['sampled_at'])));
            $adg = ($abw - (float)$prev->abw_g) / $dayDiff;
        } else {
            // first sampling compares to seed_abw_g (default 0.01g)
            if ($cycle->start_date) {
                $dayDiff = max(1, Carbon::parse($cycle->start_date)->diffInDays(Carbon::parse($data['sampled_at'])));
                $adg = ($abw - (float)($cycle->seed_abw_g ?? 0.01)) / $dayDiff;
            }
        }

        // Biomass (kg) = ABW (gram) * population (ekor) / 1000
        $population = (int)($cycle->seed_qty ?? 0);
        $biomassKg = ($population > 0) ? (($abw * $population) / 1000) : null;

        // Carrying capacity (kg/m3) = Biomass (kg) / volume (m3)
        $capacity = null;
        if ($biomassKg !== null && $pond->volume_m3 && $pond->volume_m3 > 0) {
            $capacity = $biomassKg / $pond->volume_m3;
        }

        $sampling = Sampling::create([
            'cycle_id' => $cycle->id,
            'pond_id' => $pond->id,
            'sampled_at' => Carbon::parse($data['sampled_at']),
            'sample_count_ekor' => $data['sample_count_ekor'],
            'sample_weight_g_total' => $data['sample_weight_g_total'],
            'abw_g' => round($abw, 4),
            'size_ekor_per_kg' => $size ? round($size, 2) : null,
            'adg_g_per_day' => $adg !== null ? round($adg, 4) : null,
            'doc' => $doc,
            'biomass_kg' => $biomassKg !== null ? round($biomassKg, 3) : null,
            'carrying_capacity_kg_m3' => $capacity !== null ? round($capacity, 3) : null,
            'notes' => $data['notes'] ?? null,
        ]);

        // Update cycle current pond (in case user sampling on current pond)
        if ($cycle->current_pond_id !== $pond->id) {
            $cycle->current_pond_id = $pond->id;
            $cycle->save();
        }

        return response()->json([
            'message' => 'Sampling saved',
            'sampling' => $sampling,
        ], 201);
    }
}
