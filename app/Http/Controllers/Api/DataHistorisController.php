<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Support\ProposalRecapFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DataHistorisController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewDataHistoris', Proposal::class);

        $filters = ProposalRecapFilters::validate($request, 20);

        $proposals = Proposal::query()
            ->withCount(['progressReports', 'outputs'])
            ->when($filters['dosen_id'] !== null, fn (Builder $query) => $query->where('user_id', $filters['dosen_id']))
            ->get();

        $grouped = $proposals->groupBy(fn (Proposal $proposal): int => (int) $proposal->tahun_pelaksanaan);

        $currentYear = (int) now()->year;
        $dataYears = $grouped->keys()->map(fn ($year): int => (int) $year)->all();
        $startYear = min(array_merge([2019, $currentYear], $dataYears));
        $endYear = max(array_merge([$currentYear], $dataYears));

        $rows = [];
        foreach (range($startYear, $endYear) as $year) {
            $yearProposals = $grouped->get($year, collect());
            $funded = $yearProposals->filter(fn (Proposal $proposal): bool => $proposal->status_keputusan === 'Didanai');
            $diajukan = $yearProposals->count();
            $didanai = $funded->count();
            $luaran = (int) $yearProposals->sum('outputs_count');
            $laporan = (int) $yearProposals->sum('progress_reports_count');

            $rows[] = [
                'tahun' => $year,
                'proposal_diajukan' => $diajukan,
                'proposal' => $diajukan,
                'jumlah_proposal' => $diajukan,
                'jumlah_proposal_diajukan' => $diajukan,
                'total_proposal' => $diajukan,
                'proposal_didanai' => $didanai,
                'didanai' => $didanai,
                'jumlah_didanai' => $didanai,
                'jumlah_proposal_didanai' => $didanai,
                'total_didanai' => $didanai,
                'luaran' => $luaran,
                'jumlah_luaran' => $luaran,
                'total_luaran' => $luaran,
                'laporan_terkumpul' => $laporan,
                'jumlah_laporan' => $laporan,
            ];
        }

        $isEmpty = $proposals->isEmpty();
        $message = $isEmpty ? 'Belum ada data historis' : null;

        $labels = array_column($rows, 'tahun');
        $chartDatasets = [
            [
                'label' => 'Proposal Diajukan',
                'data' => array_column($rows, 'proposal_diajukan'),
            ],
            [
                'label' => 'Proposal Didanai',
                'data' => array_column($rows, 'proposal_didanai'),
            ],
            [
                'label' => 'Luaran',
                'data' => array_column($rows, 'luaran'),
            ],
        ];

        return response()->json([
            'data' => $rows,
            'labels' => $labels,
            'datasets' => $chartDatasets,
            'chart' => [
                'labels' => $labels,
                'datasets' => $chartDatasets,
            ],
            'grafik' => [
                'labels' => $labels,
                'datasets' => $chartDatasets,
            ],
            'total' => count($rows),
            'message' => $message,
            'keterangan' => $message,
            'filters' => [
                'dosen_id' => $filters['dosen_id'],
                'acuan_akreditasi' => $filters['acuan_akreditasi'],
            ],
        ]);
    }
}
