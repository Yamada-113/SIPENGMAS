<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Skema;
use Illuminate\Http\JsonResponse;

class SkemaController extends Controller
{
    public function active(): JsonResponse
    {
        $skemas = Skema::query()
            ->where('is_active', true)
            ->whereHas('skala', fn ($query) => $query->where('is_active', true))
            ->with('skala:id,nama')
            ->orderBy('nama')
            ->get(['id', 'skala_id', 'label_dropdown', 'nama'])
            ->map(fn (Skema $skema): array => [
                'id' => $skema->id,
                'skala' => $skema->skala->nama,
                'text' => $skema->label_dropdown,
                'nama' => $skema->nama,
            ])
            ->values();

        return response()->json(['data' => $skemas]);
    }
}
