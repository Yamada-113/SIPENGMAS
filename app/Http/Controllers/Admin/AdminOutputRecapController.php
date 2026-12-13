<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Output;
use App\Models\Proposal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOutputRecapController extends Controller
{
    public function show(Request $request, Proposal $proposal): JsonResponse
    {
        abort_unless($request->user()->can('viewOutputRecap', $proposal), 403);

        $outputs = $proposal->outputs()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $types = ['jurnal', 'manuskrip', 'paten'];

        $recap = collect($types)->map(function ($type) use ($outputs): array {
            $data = $outputs->get($type);
            $count = $data ? (int) $data->total : 0;

            return [
                'type' => $type,
                'label' => ucfirst($type),
                'is_collected' => $count > 0,
                'total' => $count,
            ];
        })->values();

        return response()->json([
            'proposal' => [
                'id' => $proposal->id,
                'judul' => $proposal->identitas?->judul,
                'kategori' => $proposal->kategori,
                'status_keputusan' => $proposal->status_keputusan,
            ],
            'recap' => $recap,
        ]);
    }
}
