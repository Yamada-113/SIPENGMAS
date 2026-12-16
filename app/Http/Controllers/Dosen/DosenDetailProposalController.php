<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

class DosenDetailProposalController extends Controller
{
    public function detail($id)
    {
        $detailProposal = Proposal::with([
            'identitas',
            'biaya',
            'atribut',
            'skemaRef',
            'user',
            'anggotaDosen',
            'anggotaMahasiswa',
            'verificationChecklist',
            'pengesahan',
            'contract',
            'mediaLinks',
            'progressReports' => fn ($query) => $query->latest(),
        ])->where('id', $id)->first();

        if (!$detailProposal) {
            abort(404);
        }

        // Policy yang sama dengan endpoint detail proposal (403 kalau tidak berhak)
        abort_unless(Auth::user()->can('viewDetail', $detailProposal), 403);

        $ketua = (object) [
            'nama'  => $detailProposal->user->name ?? '-',
            'nidn'  => $detailProposal->user->nidn ?? '-',
            'peran' => 'Ketua Pengusul',
            'tipe'  => 'Ketua',
            'is_approved_dosen' => 1
        ];
        $anggota = collect([$ketua])
            ->merge($detailProposal->anggotaDosen)
            ->merge($detailProposal->anggotaMahasiswa);
        $userLogin = Auth::user();
        $myInvitation = $detailProposal->anggotaDosen
            ->where('nidn', $userLogin->nidn)
            ->first();
        $statusUndanganSaya = $myInvitation ? $myInvitation->is_approved_dosen : null;
        $idUndanganSaya     = $myInvitation ? $myInvitation->id : null;
        $lampiran = ProposalLampiran::where('proposal_id', $id)->get();

        $jalur = $detailProposal->kategori === 'Penelitian' ? 'Penelitian' : 'Pengabdian';
        $penandaTangan = User::wakilDekanAktif($jalur);

        // Ringkasan evaluasi terbaru dari penanggung jawab
        $evaluasi = $detailProposal->evaluationChecklists()->latest('updated_at')->first();
        $ringkasanEvaluasi = $evaluasi ? [
            'sesuai' => collect($evaluasi->checklist_items)->filter(fn ($nilai) => $nilai === 'sesuai')->count(),
            'total' => count((array) config('sipengmas.evaluation_checklist_items', [])),
            'catatan' => $evaluasi->catatan,
        ] : null;

        return view('dosen.dosen_detail_proposal', compact(
            'detailProposal',
            'anggota',
            'lampiran',
            'statusUndanganSaya',
            'idUndanganSaya',
            'penandaTangan',
            'ringkasanEvaluasi'
        ));
    }

    public function exportPdf($id)
    {
        $detailProposal = Proposal::with([
            'identitas',
            'biaya',
            'atribut',
            'skemaRef',
            'user',
            'pengesahan',
            'anggotaDosen',
            'anggotaMahasiswa'
        ])->findOrFail($id);

        $user = Auth::user();

        // Hanya pemilik, penanggung jawab aktif, Admin, dan Wakil Dekan.
        abort_unless($user->can('downloadPengesahan', $detailProposal), 403);

        $this->ensurePengesahanIsReady($detailProposal);

        $jalur = $detailProposal->kategori === 'Penelitian' ? 'Penelitian' : 'Pengabdian';
        $penandaTangan = User::wakilDekanAktif($jalur);

        abort_unless(
            $penandaTangan,
            422,
            "Lembar pengesahan belum dapat diterbitkan karena belum ada akun Wakil Dekan aktif untuk jalur {$jalur}. Silakan hubungi Admin untuk melengkapi akun tersebut."
        );

        $ketua = (object) [
            'nama' => $detailProposal->user->name ?? '-',
            'nidn' => $detailProposal->user->nidn ?? '-',
            'prodi' => $detailProposal->user->prodi ?? '-',
            'jabatan_fungsional' => $detailProposal->user->jabatan_fungsional ?? '-'
        ];

        $pdf = Pdf::loadView('dosen.dosen_unduh_pengesahan', [
            'p'             => $detailProposal,
            'ketua'         => $ketua,
            'penandaTangan' => $penandaTangan,
            'dosen'         => $detailProposal->anggotaDosen,
            'mahasiswa'     => $detailProposal->anggotaMahasiswa
        ]);
        $pdf->setPaper('a4', 'portrait');
        return $pdf->download('Lembar_Pengesahan_' . time() . '.pdf');
    }

    /**
     * Lembar pengesahan hanya boleh dibuat untuk proposal Didanai
     * yang data utamanya sudah lengkap.
     */
    private function ensurePengesahanIsReady(Proposal $proposal): void
    {
        $isFunded = (int) $proposal->status_progress === 4
            && $proposal->status_keputusan === 'Didanai';

        $hasCompleteData = filled($proposal->identitas?->judul)
            && $proposal->skemaRef
            && $proposal->biaya
            && $proposal->total_dana > 0
            && $proposal->pengesahan
            && filled($proposal->user?->name);

        abort_unless(
            $isFunded && $hasCompleteData,
            422,
            'Lembar pengesahan hanya dapat dibuat untuk proposal berstatus Didanai dan datanya lengkap.'
        );
    }
}