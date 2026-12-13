<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SelectionApplicantController extends Controller
{
    /**
     * Daftar pengusul yang sedang berada pada tahap seleksi.
     *
     * Draf (status 0), proposal yang ditolak (status 99), dan proposal yang
     * belum lulus administrasi (hasil revisi) tidak ditampilkan.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $proposals = Proposal::query()
            ->select([
                'id',
                'user_id',
                'skema',
                'skala_pelaksanaan',
                'kategori',
                'tahun_pelaksanaan',
                'status_progress',
                'status_keputusan',
                'submitted_at',
            ])
            ->with([
                'user:id,name',
                'identitas:proposal_id,judul',
                'skemaRef:id,nama',
                'verificationChecklist:proposal_id,hasil',
            ])
            ->whereIn('status_progress', [1, 2, 3])
            ->whereDoesntHave(
                'verificationChecklist',
                fn ($query) => $query->where('hasil', 'revisi')
            )
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 20)
            ->through(fn (Proposal $proposal): array => [
                'id' => $proposal->id,
                'nama_ketua' => $proposal->user?->name,
                'judul' => $proposal->identitas?->judul,
                'skema' => $proposal->skemaRef?->nama ?? $proposal->skema_label,
                'kategori' => $proposal->kategori,
                'tahun_pelaksanaan' => $proposal->tahun_pelaksanaan,
                'status' => $this->statusLabel($proposal),
            ]);

        return response()->json($proposals);
    }

    /**
     * Samakan label dengan daftar rekapitulasi agar proses seleksi mudah dibaca.
     */
    private function statusLabel(Proposal $proposal): string
    {
        if ((int) $proposal->status_progress === 1
            && $proposal->verificationChecklist?->hasil === 'lulus') {
            return 'Menunggu Penetapan Status Seleksi';
        }

        return $proposal->status_label;
    }
}
