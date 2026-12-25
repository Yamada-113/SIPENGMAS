<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Proposal;
use App\Models\ProposalLampiran;

class AdminListStatistikController extends Controller
{
    public function list(Request $request, $kategori)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);
        $years = range((int) date('Y') + 1, 2019);
        $selectedYear = $request->filled('year') && ctype_digit((string) $request->input('year'))
            ? (int) $request->input('year')
            : null;
        switch ($kategori) {
            case 'proposal_keseluruhan':
                $pageTitle = 'Daftar Keseluruhan Proposal';
                $query = Proposal::with(['user', 'identitas', 'biaya'])->orderByDesc('created_at');
                break;
            case 'proposal_didanai':
                $pageTitle = 'Daftar Proposal Didanai';
                $query = Proposal::with(['user', 'identitas', 'biaya'])
                    // Termasuk keputusan Didanai dan proposal disetujui/selesai (status_progress = 4) pada data lama.
                    ->where(function ($q) {
                        $q->where('status_keputusan', 'Didanai')
                            ->orWhere(function ($legacy) {
                                $legacy->whereNull('status_keputusan')->where('status_progress', 4);
                            });
                    })
                    ->orderByDesc('created_at');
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
            if (in_array($kategori, ['proposal_keseluruhan', 'proposal_didanai'])) {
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

        if (in_array($kategori, ['proposal_keseluruhan', 'proposal_didanai']) && $selectedYear !== null) {
            $query->where('tahun_pelaksanaan', $selectedYear);
        }

        $totalAnggaran = $kategori === 'proposal_didanai'
            ? (clone $query)->with('biaya')->get()->sum(fn (Proposal $item) => $item->total_dana)
            : null;

        $items = $query->paginate($perPage)->withQueryString();
        return view('admin.admin_list_statistik', compact(
            'items',
            'pageTitle',
            'kategori',
            'search',
            'years',
            'selectedYear',
            'totalAnggaran'
        ));
    }
}
