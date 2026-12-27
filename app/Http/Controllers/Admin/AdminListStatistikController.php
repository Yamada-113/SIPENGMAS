<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Support\ProposalRecapFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminListStatistikController extends Controller
{
    public function list(Request $request, $kategori)
    {
        $filters = ProposalRecapFilters::validate($request, 10);
        $search = $filters['search'];
        $perPage = $filters['per_page'];
        $years = range((int) date('Y') + 1, 2019);
        $selectedYear = $filters['year'];
        $dosenId = $filters['dosen_id'];
        $sortColumn = $filters['sort_column'];
        $sortDirection = $filters['sort_direction'];
        $proposalKategori = ['proposal_keseluruhan', 'proposal_didanai', 'proposal_tidak_didanai'];

        switch ($kategori) {
            case 'proposal_keseluruhan':
                $pageTitle = 'Daftar Keseluruhan Proposal';
                $query = Proposal::with(['user', 'identitas', 'biaya', 'skemaRef']);
                break;
            case 'proposal_didanai':
                $pageTitle = 'Daftar Proposal Didanai';
                $query = Proposal::with(['user', 'identitas', 'biaya', 'skemaRef'])
                    // Termasuk keputusan Didanai dan proposal disetujui/selesai (status_progress = 4) pada data lama.
                    ->where(function ($q) {
                        $q->where('status_keputusan', 'Didanai')
                            ->orWhere(function ($legacy) {
                                $legacy->whereNull('status_keputusan')->where('status_progress', 4);
                            });
                    });
                break;
            case 'proposal_tidak_didanai':
                $pageTitle = 'Daftar Proposal Tidak Didanai';
                $query = Proposal::with(['user', 'identitas', 'biaya', 'skemaRef'])
                    ->where('status_keputusan', 'Tidak Didanai');
                break;
            case 'artikel':
                $pageTitle = 'Daftar Artikel Ilmiah';
                $query = ProposalLampiran::with(['proposal.user', 'proposal.identitas'])->where('kategori', 'artikel')->orderByDesc('created_at');
                break;
            case 'buku':
            case 'sertifikat':
                $pageTitle = 'Daftar Sertifikat Seminar';
                $kategori = 'sertifikat';
                $query = ProposalLampiran::with(['proposal.user', 'proposal.identitas'])->where('kategori', 'sertifikat')->orderByDesc('created_at');
                break;
            case 'hki':
                $pageTitle = 'Daftar Hak Kekayaan Intelektual (HKI)';
                $query = ProposalLampiran::with(['proposal.user', 'proposal.identitas'])->where('kategori', 'hki')->orderByDesc('created_at');
                break;
            default:
                abort(404);
        }

        if ($search) {
            if (in_array($kategori, $proposalKategori, true)) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('identitas', fn($sub) => $sub->where('judul', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn($sub) => $sub->where('name', 'like', "%{$search}%"));
                });
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhereHas('proposal.identitas', fn($sub) => $sub->where('judul', 'like', "%{$search}%"))
                        ->orWhereHas('proposal.user', fn($sub) => $sub->where('name', 'like', "%{$search}%"));
                });
            }
        }

        if (in_array($kategori, $proposalKategori, true) && $selectedYear !== null) {
            $query->where('tahun_pelaksanaan', $selectedYear);
        }

        if ($dosenId !== null) {
            if (in_array($kategori, $proposalKategori, true)) {
                $query->where('user_id', $dosenId);
            } else {
                $query->whereHas('proposal', fn($sub) => $sub->where('user_id', $dosenId));
            }
        }

        $totalAnggaran = $kategori === 'proposal_didanai'
            ? (int) (clone $query)->reorder()->setEagerLoads([])->toBase()
                ->join('proposal_core_biaya', 'proposal_core_biaya.proposal_id', '=', 'proposal.id')
                ->sum(DB::raw('COALESCE(proposal_core_biaya.honor_output, 0) + COALESCE(proposal_core_biaya.belanja_non_operasional, 0) + COALESCE(proposal_core_biaya.transportasi, 0) + COALESCE(proposal_core_biaya.lain_lain, 0)'))
            : null;

        if (in_array($kategori, $proposalKategori, true)) {
            ProposalRecapFilters::applySort($query, $sortColumn, $sortDirection);
        }

        $items = $query->paginate($perPage)->withQueryString();

        $emptyMessage = null;
        if ($items->total() === 0) {
            if ($dosenId !== null) {
                $emptyMessage = 'Belum ada data untuk dosen ini';
            } elseif ($selectedYear !== null) {
                $emptyMessage = 'Belum ada data tahun ini';
            } elseif ($kategori === 'proposal_didanai') {
                $emptyMessage = 'Belum ada proposal didanai';
            } elseif ($kategori === 'proposal_tidak_didanai') {
                $emptyMessage = 'Belum ada proposal tidak didanai';
            } else {
                $emptyMessage = 'Tidak ditemukan data';
            }
        }

        return view('admin.admin_list_statistik', compact(
            'items',
            'pageTitle',
            'kategori',
            'search',
            'years',
            'selectedYear',
            'totalAnggaran',
            'dosenId',
            'sortColumn',
            'sortDirection',
            'emptyMessage'
        ));
    }
}
