<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Models\Panduan;
use App\Models\Fakultas;
use App\Models\Jabatan;

class DosenDashboardController extends Controller
{
    public function callPenelitian()
    {
        return view('dosen.call_penelitian');
    }

    public function callPengabdian()
    {
        return view('dosen.call_pengabdian');
    }

    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $userId = $user->id;
        $userNidn = $user->nidn;
        // Match dashboard counts and latest proposals with the lecturer's history,
        // including proposals where they are an approved member.
        $proposalBase = Proposal::query()->where(function ($query) use ($userId, $userNidn) {
            $query->where('user_id', $userId)
                ->orWhereHas('anggotaDosen', function ($memberQuery) use ($userNidn) {
                    $memberQuery->where('nidn', $userNidn)
                        ->where('is_approved_dosen', 1);
                });
        });
        $proposalCounts = (clone $proposalBase)
            ->selectRaw('kategori, COUNT(*) as total, SUM(CASE WHEN status_progress = 4 THEN 1 ELSE 0 END) as funded')
            ->groupBy('kategori')
            ->get()
            ->keyBy('kategori');
        $penelitianUsulan = (int) ($proposalCounts->get('Penelitian')->total ?? 0);
        $pengabdianUsulan = (int) ($proposalCounts->get('Pengabdian')->total ?? 0);
        $penelitianDidanai = (int) ($proposalCounts->get('Penelitian')->funded ?? 0);
        $pengabdianDidanai = (int) ($proposalCounts->get('Pengabdian')->funded ?? 0);
        $totalSemuaUsulan = $penelitianUsulan + $pengabdianUsulan;
        $lampiranCounts = ProposalLampiran::whereHas('proposal', function ($q) use ($userId, $userNidn) {
            $q->where('user_id', $userId)
                ->orWhereHas('anggotaDosen', function ($subQ) use ($userNidn) {
                    $subQ->where('nidn', $userNidn)->where('is_approved_dosen', 1);
                });
        })
            ->selectRaw('kategori, count(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');
        $stats = [
            'penelitian_usulan' => $penelitianUsulan,
            'penelitian_didanai' => $penelitianDidanai,
            'pengabdian_usulan' => $pengabdianUsulan,
            'pengabdian' => $pengabdianDidanai,
            'anggota'    => $totalSemuaUsulan,
            'artikel'    => $lampiranCounts->get('artikel', 0),
            'sertifikat' => $lampiranCounts->get('sertifikat', 0),
            'hki'        => $lampiranCounts->get('hki', 0),
            'dokumen'    => $lampiranCounts->get('dokumen', 0),
        ];
        $lastProposalPenelitian = (clone $proposalBase)->with(['identitas', 'skemaRef'])
            ->where('kategori', 'Penelitian')
            ->latest()
            ->first();
        $lastProposalPengabdian = (clone $proposalBase)->with(['identitas', 'skemaRef'])
            ->where('kategori', 'Pengabdian')
            ->latest()
            ->first();
        $showProfileModal = empty($user->fakultas) || empty($user->prodi);
        $kumpulanPanduan = Cache::remember('dashboard_panduan', 300, fn () => Panduan::orderByDesc('created_at')->get());
        $fakultas = Cache::remember('dashboard_fakultas_prodis', 300, fn () => Fakultas::with('prodis')->get());
        $jabatans = Cache::remember('dashboard_jabatans', 300, fn () => Jabatan::orderBy('nama')->get());
        $fakultasData = [];
        foreach ($fakultas as $f) {
            $fakultasData[$f->nama] = $f->prodis->pluck('nama');
        }
        $activeModule = request()->routeIs('dosen.penelitian') || request()->query('modul') === 'penelitian'
            ? 'penelitian'
            : 'pengabdian';

        return view('dosen.dosen_dashboard', compact(
            'stats',
            'lastProposalPenelitian',
            'lastProposalPengabdian',
            'showProfileModal',
            'kumpulanPanduan',
            'fakultas',
            'jabatans',
            'fakultasData',
            'activeModule'
        ));
    }
}
