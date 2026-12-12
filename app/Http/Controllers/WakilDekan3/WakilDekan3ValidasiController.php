<?php

namespace App\Http\Controllers\WakilDekan3;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Services\NotificationFlowService;

class WakilDekan3ValidasiController extends Controller
{
    public function signatureQueue(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $isWakilDekanPenelitian = $request->user()->isWakilDekanPenelitian();

        // Pengesah jalur Penelitian tidak boleh membuka antrean jalur lain.
        if ($request->filled('jalur') && $isWakilDekanPenelitian && $request->input('jalur') !== 'Penelitian') {
            abort(403);
        }

        // Penanda tangan mengikuti akun Wakil Dekan aktif, sama seperti lembar PDF.
        $penandaTangan = [
            'Penelitian' => User::wakilDekanAktif('Penelitian'),
            'Pengabdian' => User::wakilDekanAktif('Pengabdian'),
        ];

        $proposals = Proposal::query()
            ->with(['user:id,name', 'identitas:proposal_id,judul', 'skemaRef:id,nama', 'pengesahan'])
            ->where('status_keputusan', 'Didanai')
            ->where('status_progress', 4)
            ->when(
                $isWakilDekanPenelitian,
                fn ($query) => $query->where('kategori', 'Penelitian')
            )
            ->whereHas('verificationChecklist', fn ($query) => $query->where('hasil', 'lulus'))
            ->whereHas('pengesahan', function ($query) use ($isWakilDekanPenelitian) {
                $query->where('status_pengesahan', 'menunggu_pengesahan');

                // Akun gabungan (Wakil Dekan 3) menangani pengesahan kedua jalur.
                $query->when(
                    $isWakilDekanPenelitian,
                    fn ($sub) => $sub->where('pengesah_role', 'Wakil Dekan Penelitian'),
                    fn ($sub) => $sub->whereIn('pengesah_role', ['Wakil Dekan 3', 'Wakil Dekan Penelitian'])
                );
            })
            ->orderByDesc('updated_at')
            ->paginate($validated['per_page'] ?? 20)
            ->through(function (Proposal $proposal) use ($penandaTangan): array {
                $jalur = $proposal->kategori === 'Penelitian' ? 'Penelitian' : 'Pengabdian';
                $signer = $penandaTangan[$jalur];

                return [
                    'id' => $proposal->id,
                    'ketua' => $proposal->user?->name,
                    'judul' => $proposal->identitas?->judul,
                    'kategori' => $proposal->kategori,
                    'skema' => $proposal->skemaRef?->nama ?? $proposal->skema_label,
                    'jalur_pengesahan' => $proposal->pengesahan?->jalur_pengesahan,
                    'status_pengesahan' => $proposal->pengesahan?->status_pengesahan,
                    'penanda_tangan' => [
                        'nama' => $signer?->name,
                        'nip' => $signer?->nidn,
                        'jabatan' => $signer?->role,
                    ],
                ];
            });

        return response()->json($proposals);
    }

    public function index(Request $request)
    {
        $currentYear = date('Y');
        $years = range($currentYear + 1, 2019);
        $selectedYear = $request->input('year', $currentYear);
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');
        $baseQuery = Proposal::with(['user', 'identitas', 'biaya', 'skemaRef', 'verificationChecklist'])
            ->where('tahun_pelaksanaan', $selectedYear);
        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->whereHas('identitas', fn($sub) => $sub->where('judul', 'like', "%$search%"))
                    ->orWhereHas('user', fn($sub) => $sub->where('name', 'like', "%$search%"));
            });
        }
        $data = [
            'menunggu' => (clone $baseQuery)->where('status_progress', 1)
                ->orderByDesc('updated_at')->paginate($perPage, ['*'], 'page_m')->withQueryString(),

            'disetujui' => (clone $baseQuery)->where('status_progress', '>', 1)->where('status_progress', '!=', 99)
                ->orderByDesc('updated_at')->paginate($perPage, ['*'], 'page_d')->withQueryString(),

            'ditolak' => (clone $baseQuery)->where('status_progress', 99)
                ->orderByDesc('updated_at')->paginate($perPage, ['*'], 'page_t')->withQueryString(),
        ];
        return view('wakil_dekan3.wakil_dekan3_validasi', compact('data', 'years', 'selectedYear', 'perPage'));
    }

    public function updateKeputusan(Request $request, $id)
    {
        $proposal = Proposal::findOrFail($id);
        $request->validate([
            'keputusan' => 'required|in:terima,tolak',
            'feedback'  => 'required_if:keputusan,tolak'
        ]);
        if ($proposal->status_progress != 1) {
            return back()->with('error', 'Gagal: Proposal tidak dalam antrian Anda.');
        }

        try {
            $pesan = DB::transaction(function () use ($request, $id): string {
                $lockedProposal = Proposal::query()->lockForUpdate()->findOrFail($id);
                if ($lockedProposal->status_progress != 1) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Proposal tidak lagi berada dalam antrean Wakil Dekan.',
                    ]);
                }

                if ($request->keputusan === 'terima') {
                    $verification = $lockedProposal->verificationChecklist()->lockForUpdate()->first();
                    if ($verification?->hasil !== 'lulus') {
                        throw ValidationException::withMessages([
                            'keputusan' => 'Proposal harus lulus pemeriksaan administrasi sebelum diteruskan.',
                        ]);
                    }

                    $isPusat = trim($lockedProposal->skala_pelaksanaan) === 'Pusat';
                    $lockedProposal->update(['status_progress' => $isPusat ? 2 : 3]);
                    NotificationFlowService::wadekApproved($lockedProposal);

                    return 'Proposal disetujui. Notifikasi dikirim ke tahap selanjutnya.';
                }

                $lockedProposal->update([
                    'status_progress' => 99,
                    'feedback' => $request->feedback,
                ]);
                NotificationFlowService::proposalRejected($lockedProposal, $request->feedback, 'Wakil Dekan 3');

                return 'Proposal telah ditolak.';
            });

            return back()->with('success', $pesan);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Error Validasi Wadek 3: '.$exception->getMessage());

            return back()->with('error', 'Terjadi kesalahan sistem saat memproses validasi.');
        }
    }

    public function notifyDekanUploadTTD(Request $request)
    {
        $isSent = NotificationFlowService::remindDekanToUploadSignature();
        if ($isSent) {
            return back()->with('success', 'Notifikasi pengingat berhasil dikirim ke Dekan.');
        }
        return back()->with('error', 'Data akun Dekan tidak ditemukan.');
    }
}
