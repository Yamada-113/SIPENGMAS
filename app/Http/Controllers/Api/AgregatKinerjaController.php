<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\User;
use App\Services\RingkasanKinerjaService;
use App\Support\ProposalRecapFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AgregatKinerjaController extends Controller
{
    public function __construct(private readonly RingkasanKinerjaService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAgregatKinerja', Proposal::class);

        $filters = ProposalRecapFilters::validate($request, 20);

        $usersQuery = User::query()
            ->whereIn('role', ['Dosen', 'Dosen Pengusul'])
            ->when($filters['dosen_id'] !== null, fn (Builder $query) => $query->where('id', $filters['dosen_id']))
            ->when($filters['search'] !== null, fn (Builder $query) => $query->where('name', 'like', '%'.$filters['search'].'%'));

        $users = $usersQuery->orderBy('name')->get();

        $rows = collect($this->service->rowsForUsers($users, $filters))
            ->map(fn (array $row): array => $this->withRowAliases($row))
            ->values()
            ->all();

        $summary = [
            'total_proposal' => array_sum(array_column($rows, 'proposal_diajukan')),
            'total_didanai' => array_sum(array_column($rows, 'proposal_didanai')),
            'total_laporan_terkumpul' => array_sum(array_column($rows, 'laporan_terkumpul')),
            'total_luaran' => array_sum(array_column($rows, 'luaran')),
            'total_pendanaan' => array_sum(array_column($rows, 'total_pendanaan')),
            'total_dosen' => count($rows),
        ];
        $summary['proposal_diajukan'] = $summary['total_proposal'];
        $summary['total_proposal_diajukan'] = $summary['total_proposal'];
        $summary['proposal_didanai'] = $summary['total_didanai'];
        $summary['total_proposal_didanai'] = $summary['total_didanai'];
        $summary['laporan_terkumpul'] = $summary['total_laporan_terkumpul'];
        $summary['luaran'] = $summary['total_luaran'];
        $summary['total_pendanaan_format'] = $this->service->formatRupiah((int) $summary['total_pendanaan']);

        $isEmpty = $summary['total_proposal'] === 0
            && $summary['total_didanai'] === 0
            && $summary['total_laporan_terkumpul'] === 0
            && $summary['total_luaran'] === 0
            && $summary['total_pendanaan'] === 0;

        $message = $isEmpty ? 'Belum ada data' : null;

        return response()->json([
            'ringkasan' => $summary,
            'summary' => $summary,
            'total_proposal' => $summary['total_proposal'],
            'total_proposal_diajukan' => $summary['total_proposal'],
            'total_didanai' => $summary['total_didanai'],
            'total_proposal_didanai' => $summary['total_didanai'],
            'total_laporan_terkumpul' => $summary['total_laporan_terkumpul'],
            'total_luaran' => $summary['total_luaran'],
            'total_pendanaan' => $summary['total_pendanaan'],
            'data' => $rows,
            'daftar_dosen' => $rows,
            'total' => count($rows),
            'total_dosen' => count($rows),
            'message' => $message,
            'keterangan' => $message,
            'filters' => [
                'acuan_akreditasi' => $filters['acuan_akreditasi'],
                'acuan_year' => $filters['acuan_year'],
                'tahun' => $filters['acuan_year'] ?? $filters['year'],
                'dosen_id' => $filters['dosen_id'],
                'search' => $filters['search'],
            ],
        ]);
    }

    private function withRowAliases(array $row): array
    {
        return array_merge($row, [
            'nama_dosen' => $row['nama'],
            'proposal' => $row['proposal_diajukan'],
            'jumlah_proposal' => $row['proposal_diajukan'],
            'total_proposal' => $row['proposal_diajukan'],
            'proposal_diajukan' => $row['proposal_diajukan'],
            'didanai' => $row['proposal_didanai'],
            'jumlah_didanai' => $row['proposal_didanai'],
            'total_didanai' => $row['proposal_didanai'],
            'jumlah_laporan' => $row['laporan_terkumpul'],
            'total_laporan' => $row['laporan_terkumpul'],
            'total_luaran' => $row['luaran'],
            'jumlah_luaran' => $row['luaran'],
            'total_dana' => $row['total_pendanaan'],
            'total_anggaran' => $row['total_pendanaan'],
        ]);
    }
}
