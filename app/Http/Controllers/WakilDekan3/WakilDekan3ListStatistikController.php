<?php

namespace App\Http\Controllers\WakilDekan3;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Support\ProposalRecapFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WakilDekan3ListStatistikController extends Controller
{
    public function showList(Request $request, $kategori)
    {
        $filters = ProposalRecapFilters::validate($request, 10);
        $perPage = $filters['per_page'];
        $search = $filters['search'];
        $currentYear = (int) date('Y');
        $selectedYear = $filters['year'];
        $dosenId = $filters['dosen_id'];
        $sortColumn = $filters['sort_column'];
        $sortDirection = $filters['sort_direction'];
        $effectiveYear = $selectedYear ?? $currentYear;
        $years = range($currentYear + 1, 2019);
        $totalAnggaran = null;
        $proposalKategori = ['total_usulan', 'proposal_disetujui', 'proposal_tidak_didanai'];

        if (in_array($kategori, $proposalKategori, true)) {
            $pageTitle = match ($kategori) {
                'total_usulan' => 'Semua Riwayat Usulan Masuk',
                'proposal_disetujui' => 'Riwayat Proposal Disetujui',
                default => 'Riwayat Proposal Tidak Didanai',
            };
            $query = Proposal::with(['identitas', 'user', 'biaya', 'skemaRef'])
                ->when($selectedYear !== null, fn ($q) => $q->where('tahun_pelaksanaan', $selectedYear))
                ->when($dosenId !== null, fn ($q) => $q->where('user_id', $dosenId));
            if ($kategori == 'total_usulan') {
                $query->where('status_progress', '>=', 1);
            } elseif ($kategori == 'proposal_disetujui') {
                // Termasuk keputusan Didanai dan proposal disetujui/selesai (status_progress = 4) pada data lama.
                $query->where(function ($q) {
                    $q->where('status_keputusan', 'Didanai')
                        ->orWhere(function ($legacy) {
                            $legacy->whereNull('status_keputusan')->where('status_progress', 4);
                        });
                });
            } else {
                $query->where('status_keputusan', 'Tidak Didanai');
            }
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('identitas', fn($sub) => $sub->where('judul', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn($sub) => $sub->where('name', 'like', "%{$search}%"));
                });
            }
            if ($kategori == 'proposal_disetujui') {
                $totalAnggaran = (int) (clone $query)->reorder()->setEagerLoads([])->toBase()
                    ->join('proposal_core_biaya', 'proposal_core_biaya.proposal_id', '=', 'proposal.id')
                    ->sum(DB::raw('COALESCE(proposal_core_biaya.honor_output, 0) + COALESCE(proposal_core_biaya.belanja_non_operasional, 0) + COALESCE(proposal_core_biaya.transportasi, 0) + COALESCE(proposal_core_biaya.lain_lain, 0)'));
            }
            ProposalRecapFilters::applySort($query, $sortColumn, $sortDirection);
            $items = $query->paginate($perPage)->withQueryString();
        } else {
            $titles = ['artikel' => 'Rekap Artikel', 'sertifikat' => 'Rekap Sertifikat', 'hki' => 'Rekap HKI'];
            $pageTitle = $titles[$kategori] ?? ucfirst($kategori);
            $query = ProposalLampiran::with(['proposal.identitas', 'proposal.user', 'proposal.skemaRef'])
                ->where('kategori', $kategori)
                ->whereHas('proposal', function ($q) use ($effectiveYear) {
                    $q->where('tahun_pelaksanaan', $effectiveYear)
                        ->where('status_progress', '>', 1)
                        ->where('status_progress', '!=', 99);
                });
            if ($dosenId !== null) {
                $query->whereHas('proposal', fn ($q) => $q->where('user_id', $dosenId));
            }
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhereHas('proposal.identitas', fn($sub) => $sub->where('judul', 'like', "%{$search}%"));
                });
            }
            $items = $query->latest()->paginate($perPage)->withQueryString();
        }

        $emptyMessage = null;
        if ($items->total() === 0) {
            if ($dosenId !== null) {
                $emptyMessage = 'Belum ada data untuk dosen ini';
            } elseif ($selectedYear !== null) {
                $emptyMessage = 'Belum ada data tahun ini';
            } elseif ($kategori === 'proposal_disetujui') {
                $emptyMessage = 'Belum ada proposal didanai';
            } elseif ($kategori === 'proposal_tidak_didanai') {
                $emptyMessage = 'Belum ada proposal tidak didanai';
            } else {
                $emptyMessage = 'Tidak ditemukan data';
            }
        }

        return view('wakil_dekan3.wakil_dekan3_list_statistik', compact(
            'items',
            'pageTitle',
            'kategori',
            'search',
            'years',
            'selectedYear',
            'perPage',
            'totalAnggaran',
            'dosenId',
            'sortColumn',
            'sortDirection',
            'emptyMessage'
        ));
    }
}
