<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RingkasanKinerjaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RingkasanCapaianController extends Controller
{
    public function __construct(private readonly RingkasanKinerjaService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $targetId = $request->query('user_id')
            ?? $request->query('dosen_id')
            ?? $request->query('id')
            ?? $request->user()->id;

        $target = User::findOrFail($targetId);

        return $this->respond($request, $target);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        return $this->respond($request, $user);
    }

    public function dosen(Request $request, User $user): JsonResponse
    {
        return $this->respond($request, $user);
    }

    private function respond(Request $request, User $target): JsonResponse
    {
        $actor = $request->user();
        $allowed = $actor->id === $target->id
            || in_array($actor->role, ['Admin', 'Wakil Dekan 3', 'Wakil Dekan'], true);

        abort_unless($allowed, 403);

        $summary = $this->service->summaryForUser($target->id);
        $ringkasan = $this->withMetricAliases($summary);

        return response()->json(array_merge([
            'user_id' => $target->id,
            'dosen_id' => $target->id,
            'nama' => $target->name,
            'name' => $target->name,
            'nidn' => $target->nidn,
            'user' => [
                'id' => $target->id,
                'nama' => $target->name,
                'name' => $target->name,
                'nidn' => $target->nidn,
                'prodi' => $target->prodi,
                'fakultas' => $target->fakultas,
            ],
            'ringkasan' => $ringkasan,
            'ringkasan_capaian' => $ringkasan,
            'data' => $ringkasan,
        ], $ringkasan));
    }

    private function withMetricAliases(array $summary): array
    {
        return array_merge($summary, [
            'total_proposal' => $summary['proposal_diajukan'],
            'total_proposal_diajukan' => $summary['proposal_diajukan'],
            'jumlah_proposal' => $summary['proposal_diajukan'],
            'jumlah_proposal_diajukan' => $summary['proposal_diajukan'],
            'jumlah_proposal_didanai' => $summary['proposal_didanai'],
            'total_proposal_didanai' => $summary['proposal_didanai'],
            'proposal_diajukan' => $summary['proposal_diajukan'],
            'didanai' => $summary['proposal_didanai'],
            'jumlah_didanai' => $summary['proposal_didanai'],
            'laporan' => $summary['laporan_terkumpul'],
            'jumlah_laporan' => $summary['laporan_terkumpul'],
            'total_laporan' => $summary['laporan_terkumpul'],
            'total_luaran' => $summary['luaran'],
            'jumlah_luaran' => $summary['luaran'],
            'total_dana' => $summary['total_pendanaan'],
            'total_anggaran' => $summary['total_pendanaan'],
            'dana_didanai' => $summary['total_pendanaan'],
            'total_dana_didanai' => $summary['total_pendanaan'],
        ]);
    }
}
