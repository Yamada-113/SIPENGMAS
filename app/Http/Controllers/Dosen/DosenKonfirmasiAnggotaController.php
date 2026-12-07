<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\ProposalCoreAnggotaDosen;
use App\Services\NotificationFlowService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DosenKonfirmasiAnggotaController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $currentYear = date('Y');
        $years = range($currentYear + 1, 2019);
        $selectedYear = $request->input('year', $currentYear);
        $perPage = in_array($request->input('per_page'), [5, 10, 50]) ? $request->input('per_page') : 10;
        $search = $request->input('search');
        $baseQuery = ProposalCoreAnggotaDosen::with([
            'proposal.user',
            'proposal.identitas',
            'proposal.biaya',
        ])->where('nidn', $user->nidn);
        $baseQuery->whereHas('proposal', function ($q) use ($selectedYear, $search) {
            $q->where('tahun_pelaksanaan', $selectedYear);
            if ($search) {
                $q->whereHas('identitas', fn ($sq) => $sq->where('judul', 'like', "%{$search}%"));
            }
        });
        $data = [
            'invitations' => (clone $baseQuery)
                ->where('is_approved_dosen', 0)
                ->whereHas('proposal', fn ($q) => $q->whereIn('status_progress', [0, 1]))
                ->latest()
                ->paginate($perPage, ['*'], 'page_inv')
                ->withQueryString(),
            'waiting' => (clone $baseQuery)
                ->where('is_approved_dosen', 1)
                ->whereHas('proposal', fn ($q) => $q->where('status_progress', 0))
                ->latest('updated_at')
                ->paginate($perPage, ['*'], 'page_wait')
                ->withQueryString(),
            'process' => (clone $baseQuery)
                ->where('is_approved_dosen', 1)
                ->whereHas('proposal', function ($q) {
                    $q->whereBetween('status_progress', [1, 3]);
                })
                ->latest('updated_at')
                ->paginate($perPage, ['*'], 'page_proc')
                ->withQueryString(),
            'finished' => (clone $baseQuery)
                ->where('is_approved_dosen', 1) // Pastikan user sudah join
                ->whereHas('proposal', function ($q) {
                    $q->whereIn('status_progress', [4, 99]);
                })
                ->latest('updated_at')
                ->paginate($perPage, ['*'], 'page_fin')
                ->withQueryString(),
        ];

        return view('dosen.dosen_konfirmasi_anggota', compact('data', 'years', 'selectedYear', 'perPage'));
    }

    public function terima($id)
    {
        try {
            DB::transaction(function () use ($id): void {
                $anggota = ProposalCoreAnggotaDosen::query()->lockForUpdate()->findOrFail($id);
                if ($anggota->nidn !== Auth::user()->nidn) {
                    throw new Exception('Unauthorized action.');
                }

                $proposal = Proposal::query()->lockForUpdate()->findOrFail($anggota->proposal_id);
                if (! in_array((int) $proposal->status_progress, [0, 1], true)) {
                    throw new Exception('Gagal: Proposal sudah diproses atau dibatalkan.');
                }

                if ($anggota->is_approved_dosen) {
                    return;
                }

                $isDraft = (int) $proposal->status_progress === 0;
                $pendingCount = ProposalCoreAnggotaDosen::where('proposal_id', $proposal->id)
                    ->where('is_approved_dosen', 0)
                    ->count();

                if ($pendingCount === 1 && $isDraft) {
                    $this->ensureProposalReadyForVerification($proposal);
                }

                $anggota->update(['is_approved_dosen' => 1]);

                if ($pendingCount === 1 && $isDraft) {
                    $proposal->update([
                        'status_progress' => 1,
                        'submitted_at' => now(),
                    ]);
                    if (class_exists(NotificationFlowService::class)) {
                        NotificationFlowService::anggotaApproved($proposal);
                    }
                }
            });

            return back()->with('success', 'Berhasil bergabung dengan proposal.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function ensureProposalReadyForVerification(Proposal $proposal): void
    {
        $identitas = $proposal->identitas;
        $atribut = $proposal->atribut;
        $biaya = $proposal->biaya;
        $pengesahan = $proposal->pengesahan;

        $requiredValues = [
            $proposal->tahun_pelaksanaan,
            $proposal->skala_pelaksanaan,
            $proposal->skema,
            $identitas?->judul,
            $identitas?->abstrak,
            $identitas?->keyword,
            $identitas?->periode_kegiatan,
            $identitas?->bidang_fokus,
            $identitas?->jenis_kegiatan_id,
            $atribut?->rumpun_ilmu,
            $atribut?->nama_institusi_mitra,
            $atribut?->alamat_mitra,
            $biaya?->honor_output,
            $biaya?->belanja_non_operasional,
            $biaya?->transportasi,
            $biaya?->lain_lain,
            $pengesahan?->kota,
            $pengesahan?->jabatan_mengetahui,
            $pengesahan?->nama_mengetahui,
            $pengesahan?->nip_mengetahui,
            $pengesahan?->jabatan_menyetujui,
            $pengesahan?->nama_menyetujui,
            $pengesahan?->nip_menyetujui,
        ];

        foreach ($requiredValues as $value) {
            if ($value === null || $value === '') {
                throw new Exception('Proposal belum lengkap dan belum dapat diteruskan ke verifikasi administrasi.');
            }
        }

        if (! $proposal->anggotaMahasiswa()->exists()) {
            throw new Exception('Minimal satu anggota mahasiswa wajib ditambahkan sebelum proposal diteruskan.');
        }

        if (! $proposal->anggotaDosen()->exists()) {
            throw new Exception('Proposal belum memiliki anggota dosen.');
        }

        $filePath = $proposal->file_proposal;
        if (! $filePath || ! Storage::disk('local')->exists($filePath)) {
            throw new Exception('Berkas proposal PDF wajib tersedia sebelum proposal diteruskan.');
        }

        $stream = Storage::disk('local')->readStream($filePath);
        if ($stream === false) {
            throw new Exception('Berkas proposal PDF tidak dapat dibaca.');
        }

        $header = fread($stream, 1024);
        fclose($stream);
        if ($header === false || strpos($header, '%PDF-') === false) {
            throw new Exception('Berkas proposal wajib berupa PDF yang valid.');
        }
    }

    public function tolak($id)
    {
        try {
            $anggota = ProposalCoreAnggotaDosen::findOrFail($id);
            if ($anggota->nidn !== Auth::user()->nidn) {
                throw new Exception('Unauthorized action.');
            }
            DB::transaction(function () use ($anggota) {
                Proposal::where('id', $anggota->proposal_id)->update(['status_progress' => 99]);
                $anggota->delete();
            });

            return back()->with('success', 'Undangan ditolak. Proposal dibatalkan.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
