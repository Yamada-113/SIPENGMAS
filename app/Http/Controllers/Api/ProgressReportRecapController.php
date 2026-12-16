<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deadline;
use App\Models\Proposal;
use App\Support\ProgressReportStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class ProgressReportRecapController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:sudah,belum,terlambat'],
            'tahun' => ['sometimes', 'integer', 'digits:4'],
            'kategori' => ['sometimes', 'in:Penelitian,Pengabdian'],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $now = now();
        $configuredDeadline = Deadline::query()
            ->where('type', Deadline::TYPE_PROGRESS_REPORT)
            ->value('due_date');
        $configuredDeadline = $configuredDeadline
            ? \Illuminate\Support\Carbon::parse($configuredDeadline)
            : null;

        $rows = Proposal::query()
            ->with([
                'user:id,name',
                'identitas:proposal_id,judul',
                'contract:id,proposal_id,contract_date',
                'penanggungJawab:id,name',
            ])
            ->withCount('progressReports')
            ->withCount([
                'outputs as jurnal_outputs_count' => fn ($query) => $query->where('type', 'jurnal'),
                'outputs as manuskrip_outputs_count' => fn ($query) => $query->where('type', 'manuskrip'),
                'outputs as paten_outputs_count' => fn ($query) => $query->where('type', 'paten'),
            ])
            ->withMax('progressReports', 'created_at')
            ->where('status_keputusan', 'Didanai')
            ->when(isset($validated['tahun']), fn ($query) => $query->where('tahun_pelaksanaan', $validated['tahun']))
            ->when(isset($validated['kategori']), fn ($query) => $query->where('kategori', $validated['kategori']))
            ->when(filled($validated['search'] ?? null), function ($query) use ($validated) {
                $search = $validated['search'];

                $query->where(function ($query) use ($search) {
                    $query->whereHas('identitas', fn ($sub) => $sub->where('judul', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($sub) => $sub->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tahun_pelaksanaan')
            ->orderBy('id')
            ->get()
            ->map(function (Proposal $proposal) use ($now, $configuredDeadline): array {
                $status = ProgressReportStatus::for($proposal, $now, $configuredDeadline);
                $deadline = ProgressReportStatus::deadlineFor($proposal, $configuredDeadline);

                return [
                    'id' => $proposal->id,
                    'judul' => $proposal->identitas?->judul,
                    'pengusul' => $proposal->user?->name,
                    'kategori' => $proposal->kategori,
                    'tahun_pelaksanaan' => $proposal->tahun_pelaksanaan,
                    'penanggung_jawab' => $proposal->penanggungJawab?->name,
                    'status_laporan' => [
                        'kode' => $status,
                        'label' => ProgressReportStatus::label($status),
                    ],
                    'jumlah_laporan' => (int) $proposal->progress_reports_count,
                    'laporan_terakhir' => $proposal->progress_reports_max_created_at,
                    'batas_laporan' => $deadline?->toDateString(),
                    'status_luaran' => [
                        'jurnal' => [
                            'jumlah' => (int) $proposal->jurnal_outputs_count,
                            'terkumpul' => $proposal->jurnal_outputs_count > 0,
                        ],
                        'manuskrip' => [
                            'jumlah' => (int) $proposal->manuskrip_outputs_count,
                            'terkumpul' => $proposal->manuskrip_outputs_count > 0,
                        ],
                        'paten' => [
                            'jumlah' => (int) $proposal->paten_outputs_count,
                            'terkumpul' => $proposal->paten_outputs_count > 0,
                        ],
                    ],
                ];
            })
            ->when(isset($validated['status']), fn ($rows) => $rows->where('status_laporan.kode', $validated['status'])->values());

        $perPage = $validated['per_page'] ?? 20;
        $page = Paginator::resolveCurrentPage();

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        return response()->json($paginator);
    }
}
