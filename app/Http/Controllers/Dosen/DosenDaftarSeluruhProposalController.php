<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DosenDaftarSeluruhProposalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        Log::info('Penanggung jawab mengakses daftar seluruh proposal', [
            'user_id' => $request->user()->id,
        ]);

        $proposals = Proposal::query()
            ->select([
                'id',
                'user_id',
                'skala_pelaksanaan',
                'skema',
                'status_progress',
                'created_at',
            ])
            ->with([
                'user:id,name',
                'identitas:proposal_id,judul,jenis_kegiatan_nama',
                'anggotaDosen:proposal_id,nama,peran',
                'anggotaMahasiswa:proposal_id,nama,peran',
            ])
            ->orderByDesc('created_at')
            ->paginate($validated['per_page'] ?? 20)
            ->through(fn (Proposal $proposal): array => [
                'id' => $proposal->id,
                'judul' => $proposal->identitas?->judul,
                'pengusul' => $proposal->user?->name,
                'anggota' => $proposal->anggotaDosen
                    ->map(fn ($anggota): array => [
                        'nama' => $anggota->nama,
                        'peran' => $anggota->peran,
                        'jenis' => 'dosen',
                    ])
                    ->concat($proposal->anggotaMahasiswa->map(fn ($anggota): array => [
                        'nama' => $anggota->nama,
                        'peran' => $anggota->peran,
                        'jenis' => 'mahasiswa',
                    ]))
                    ->values(),
                'jenis_kegiatan' => $proposal->identitas?->jenis_kegiatan_nama,
                'skala' => $proposal->skala_pelaksanaan,
                'skema' => [
                    'id' => $proposal->skema,
                    'label' => $proposal->skema_label,
                ],
                'status' => [
                    'kode' => $proposal->status_progress,
                    'label' => $proposal->status_label,
                ],
            ]);

        return response()->json($proposals);
    }
}
