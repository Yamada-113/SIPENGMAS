<?php

namespace App\Http\Controllers\WakilDekan3;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Proposal;
use App\Models\ProposalLampiran;

class WakilDekan3ListStatistikController extends Controller
{
    public function showList(Request $request, $kategori)
    {
        $perPage = in_array($request->input('per_page'), [5, 10, 25, 50]) ? $request->input('per_page') : 10;
        $search = $request->input('search');
        $currentYear = (int) date('Y');
        $selectedYear = $request->filled('year') && ctype_digit((string) $request->input('year'))
            ? (int) $request->input('year')
            : null;
        $effectiveYear = $selectedYear ?? $currentYear;
        $years = range($currentYear + 1, 2019);
        $totalAnggaran = null;
        if (in_array($kategori, ['total_usulan', 'proposal_disetujui'])) {
            $pageTitle = ($kategori == 'total_usulan') ? 'Semua Riwayat Usulan Masuk' : 'Riwayat Proposal Disetujui';
            $query = Proposal::with(['identitas', 'user', 'biaya', 'skemaRef'])
                ->when($selectedYear !== null, fn ($q) => $q->where('tahun_pelaksanaan', $selectedYear));
            if ($kategori == 'total_usulan') {
                $query->where('status_progress', '>=', 1);
            } else {
                // Termasuk keputusan Didanai dan proposal disetujui/selesai (status_progress = 4) pada data lama.
                $query->where(function ($q) {
                    $q->where('status_keputusan', 'Didanai')
                        ->orWhere(function ($legacy) {
                            $legacy->whereNull('status_keputusan')->where('status_progress', 4);
                        });
                });
            }
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('identitas', fn($sub) => $sub->where('judul', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn($sub) => $sub->where('name', 'like', "%{$search}%"));
                });
            }
            if ($kategori == 'proposal_disetujui') {
                $totalAnggaran = (clone $query)->get()->sum(fn (Proposal $item) => $item->total_dana);
            }
            $items = $query->latest('updated_at')
                ->paginate($perPage)
                ->withQueryString();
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
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhereHas('proposal.identitas', fn($sub) => $sub->where('judul', 'like', "%{$search}%"));
                });
            }
            $items = $query->latest()->paginate($perPage)->withQueryString();
        }
        return view('wakil_dekan3.wakil_dekan3_list_statistik', compact(
            'items',
            'pageTitle',
            'kategori',
            'search',
            'years',
            'selectedYear',
            'perPage',
            'totalAnggaran'
        ));
    }
}
