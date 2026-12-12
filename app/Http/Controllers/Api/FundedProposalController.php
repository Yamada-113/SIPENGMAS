<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FundedProposalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $proposals = Proposal::query()
            ->with([
                'user:id,name',
                'identitas:proposal_id,judul',
                'skemaRef:id,nama',
            ])
            ->where('status_keputusan', 'Didanai')
            ->where('status_progress', 4)
            ->whereHas('verificationChecklist', fn ($query) => $query->where('hasil', 'lulus'))
            ->orderByDesc('keputusan_pada')
            ->paginate($validated['per_page'] ?? 20)
            ->through(fn (Proposal $proposal): array => [
                'id' => $proposal->id,
                'nama_ketua' => $proposal->user?->name,
                'judul' => $proposal->identitas?->judul,
                'skema' => $proposal->skemaRef?->nama ?? $proposal->skema_label,
                'kategori' => $proposal->kategori ?? 'Pengabdian',
            ]);

        return response()->json($proposals);
    }
}
