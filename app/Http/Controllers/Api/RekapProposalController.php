<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Support\ProposalRecapFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RekapProposalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['sometimes', 'nullable', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }

                if ($this->normalizeStatus($value) === null) {
                    $fail('Status rekap harus didanai atau tidak didanai.');
                }
            }],
        ]);

        $status = $this->normalizeStatus($request->query('status', 'didanai')) ?? 'Didanai';

        return $this->respond($request, $status);
    }

    public function didanai(Request $request): JsonResponse
    {
        return $this->respond($request, 'Didanai');
    }

    public function tidakDidanai(Request $request): JsonResponse
    {
        return $this->respond($request, 'Tidak Didanai');
    }

    public function pageDitolak(Request $request): View
    {
        return $this->page($request, 'Tidak Didanai');
    }

    public function page(Request $request, string $status = 'Didanai'): View
    {
        Gate::authorize('viewProposalRecap', Proposal::class);

        $filters = ProposalRecapFilters::validate($request, 10);
        $effectiveYear = $filters['acuan_year'] ?? $filters['year'];
        $query = Proposal::query()
            ->with(['user:id,name', 'identitas:proposal_id,judul', 'biaya', 'skemaRef:id,nama'])
            ->where('status_keputusan', $status)
            ->when($effectiveYear !== null, fn (Builder $builder) => $builder->where('tahun_pelaksanaan', $effectiveYear))
            ->when($filters['dosen_id'] !== null, fn (Builder $builder) => $builder->where('user_id', $filters['dosen_id']))
            ->when($filters['search'] !== null, function (Builder $builder) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $builder->where(function (Builder $inner) use ($term): void {
                    $inner->whereHas('identitas', fn (Builder $identitas) => $identitas->where('judul', 'like', $term))
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $term));
                });
            });

        $totalAnggaran = (int) (clone $query)->get()->sum(
            fn (Proposal $proposal): int => (int) $proposal->total_dana
        );

        ProposalRecapFilters::applySort($query, $filters['sort_column'], $filters['sort_direction']);
        $items = $query->paginate($filters['per_page'])->withQueryString();
        $emptyMessage = $this->emptyMessage($status, $filters, $items->total());
        $years = range((int) date('Y') + 1, 2019);

        $view = $status === 'Tidak Didanai' ? 'shared.rejected_proposal_recap' : 'shared.funded_proposal_recap';

        return view($view, compact(
            'items',
            'filters',
            'totalAnggaran',
            'emptyMessage',
            'years'
        ));
    }

    private function respond(Request $request, string $status): JsonResponse
    {
        Gate::authorize('viewProposalRecap', Proposal::class);

        $filters = ProposalRecapFilters::validate($request, 20);

        $effectiveYear = $filters['acuan_year'] ?? $filters['year'];

        $baseQuery = Proposal::query()
            ->with([
                'user:id,name',
                'identitas:proposal_id,judul',
                'biaya',
                'skemaRef:id,nama',
            ])
            ->where('status_keputusan', $status)
            ->when($effectiveYear !== null, fn (Builder $query) => $query->where('tahun_pelaksanaan', $effectiveYear))
            ->when($filters['dosen_id'] !== null, fn (Builder $query) => $query->where('user_id', $filters['dosen_id']))
            ->when($filters['search'] !== null, function (Builder $query) use ($filters): void {
                $term = '%'.$filters['search'].'%';

                $query->where(function (Builder $inner) use ($term): void {
                    $inner->whereHas('identitas', fn (Builder $identitas) => $identitas->where('judul', 'like', $term))
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $term));
                });
            });

        $totalAnggaran = (int) (clone $baseQuery)
            ->get()
            ->sum(fn (Proposal $proposal): int => (int) $proposal->total_dana);

        $query = clone $baseQuery;
        ProposalRecapFilters::applySort($query, $filters['sort_column'], $filters['sort_direction']);

        $paginator = $query
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Proposal $proposal): array => $this->formatRow($proposal, $status));

        $emptyMessage = $this->emptyMessage($status, $filters, $paginator->total());

        return response()->json(array_merge($paginator->toArray(), [
            'total_anggaran' => $totalAnggaran,
            'message' => $emptyMessage,
            'keterangan' => $emptyMessage,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
            'filters' => [
                'status' => $status,
                'tahun' => $filters['year'],
                'acuan_akreditasi' => $filters['acuan_akreditasi'],
                'tahun_acuan' => $filters['acuan_year'],
                'dosen_id' => $filters['dosen_id'],
                'search' => $filters['search'],
                'sort_by' => $filters['sort_column'],
                'sort_dir' => $filters['sort_direction'],
            ],
        ]));
    }

    private function formatRow(Proposal $proposal, string $status): array
    {
        $alasan = trim((string) ($proposal->catatan_keputusan ?? ''));
        $alasan = $alasan === '' ? '-' : $alasan;

        $row = [
            'id' => $proposal->id,
            'judul' => $proposal->identitas?->judul,
            'ketua' => $proposal->user?->name,
            'nama_ketua' => $proposal->user?->name,
            'skema' => $proposal->skemaRef?->nama ?? $proposal->skema_label,
            'anggaran' => (int) $proposal->total_dana,
            'tahun' => (int) $proposal->tahun_pelaksanaan,
            'tahun_pelaksanaan' => (int) $proposal->tahun_pelaksanaan,
            'status' => $status,
            'status_keputusan' => $status,
        ];

        if ($status === 'Tidak Didanai') {
            $row['alasan_penolakan'] = $alasan;
            $row['alasan'] = $alasan;
            $row['catatan_keputusan'] = $alasan;
            $row['tahun_pengajuan'] = (int) $proposal->tahun_pelaksanaan;
        }

        return $row;
    }

    private function normalizeStatus(mixed $status): ?string
    {
        if (! is_string($status)) {
            return null;
        }

        return match (strtolower(trim($status))) {
            'didanai' => 'Didanai',
            'tidak didanai', 'tidak_didanai', 'tidak-didanai' => 'Tidak Didanai',
            default => null,
        };
    }

    private function emptyMessage(string $status, array $filters, int $total): ?string
    {
        if ($total > 0) {
            return null;
        }

        if ($filters['acuan_akreditasi'] !== null) {
            return 'Belum ada data';
        }

        if ($filters['dosen_id'] !== null) {
            return 'Belum ada data untuk dosen ini';
        }

        if ($filters['year'] !== null) {
            return 'Belum ada data tahun ini';
        }

        return $status === 'Tidak Didanai'
            ? 'Belum ada proposal tidak didanai'
            : 'Belum ada proposal didanai';
    }
}
