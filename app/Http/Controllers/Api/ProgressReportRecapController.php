<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deadline;
use App\Models\Proposal;
use App\Support\AkreditasiFilter;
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
            'acuan_akreditasi' => ['sometimes', 'nullable', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }

                if (AkreditasiFilter::normalize($value) === null) {
                    $fail('Acuan akreditasi harus TS, TS-1, atau TS-2.');
                }
            }],
            'kategori' => ['sometimes', 'in:Penelitian,Pengabdian'],
            'dosen_id' => ['sometimes', 'nullable', 'integer', \Illuminate\Validation\Rule::exists('users', 'id')],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $now = now();
        $adminDeadline = Deadline::progressReport();
        $acuan = AkreditasiFilter::normalize($validated['acuan_akreditasi'] ?? null);
        $effectiveYear = AkreditasiFilter::yearFor($acuan) ?? ($validated['tahun'] ?? null);

        $proposals = Proposal::query()
            ->with([
                'identitas',
                'user',
                'progressReports' => fn ($query) => $query->select('id', 'proposal_id', 'created_at'),
                'contract:id,proposal_id,contract_date',
                'outputs:id,proposal_id,type',
            ])
            ->withCount('progressReports')
            ->whereHas('identitas')
            ->where('status_keputusan', 'Didanai')
            ->when($effectiveYear !== null, fn ($query) => $query->where('tahun_pelaksanaan', $effectiveYear))
            ->when(isset($validated['dosen_id']), fn ($query) => $query->where('user_id', $validated['dosen_id']))
            ->when(isset($validated['kategori']), fn ($query) => $query->where('kategori', $validated['kategori']))
            ->when(isset($validated['search']), function ($query) use ($validated): void {
                $term = '%'.$validated['search'].'%';

                $query->where(function ($inner) use ($term): void {
                    $inner->whereHas('identitas', fn ($identitas) => $identitas->where('judul', 'like', $term))
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term));
                });
            })
            ->latest()
            ->get()
            ->map(fn (Proposal $proposal): array => $this->rowFor($proposal, $now, $adminDeadline))
            ->when(isset($validated['status']), fn ($rows) => $rows->where('status_laporan.kode', $validated['status'])->values())
            ->values();

        $perPage = (int) ($validated['per_page'] ?? 20);
        $page = Paginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $proposals->forPage($page, $perPage)->values(),
            $proposals->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        );

        return response()->json([
            'data' => $paginator->items(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
            'current_page' => $paginator->currentPage(),
            'prev_page_url' => $paginator->previousPageUrl(),
            'next_page_url' => $paginator->nextPageUrl(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'due_days' => ProgressReportStatus::dueDays(),
            ],
            'filters' => [
                'status' => $validated['status'] ?? null,
                'tahun' => $validated['tahun'] ?? null,
                'acuan_akreditasi' => $acuan,
                'tahun_acuan' => AkreditasiFilter::yearFor($acuan),
                'kategori' => $validated['kategori'] ?? null,
                'dosen_id' => $validated['dosen_id'] ?? null,
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }

    private function rowFor(Proposal $proposal, \DateTimeInterface $now, ?Deadline $adminDeadline): array
    {
        $hasReport = $proposal->progress_reports_count > 0
            || $proposal->relationLoaded('progressReports') && $proposal->progressReports->isNotEmpty();
        $deadline = ProgressReportStatus::deadlineFor($proposal, $adminDeadline);
        $latestReportAt = $proposal->progressReports
            ->sortByDesc('created_at')
            ->first()
            ?->created_at;
        $status = $this->statusFor($hasReport, $deadline, $now);

        return [
            'id' => $proposal->id,
            'judul' => $proposal->identitas?->judul,
            'pengusul' => $proposal->user?->name,
            'kategori' => $proposal->kategori,
            'tahun_pelaksanaan' => $proposal->tahun_pelaksanaan,
            'status_laporan' => $status,
            'jumlah_laporan' => (int) $proposal->progress_reports_count,
            'batas_laporan' => $deadline?->toDateString(),
            'laporan_terakhir' => $latestReportAt?->toIso8601String(),
            'status_luaran' => $this->outputStatus($proposal),
        ];
    }

    /**
     * Status pelaporan: sudah bila ada laporan, terlambat bila batas lewat,
     * selain itu belum.
     */
    private function statusFor(bool $hasReport, ?\Illuminate\Support\Carbon $deadline, \DateTimeInterface $now): array
    {
        $status = ProgressReportStatus::resolve($hasReport, $deadline, $now);

        return match ($status) {
            ProgressReportStatus::SUDAH => [
                'kode' => ProgressReportStatus::SUDAH,
                'label' => 'Sudah',
                'badge_class' => 'success',
            ],
            ProgressReportStatus::TERLAMBAT => [
                'kode' => ProgressReportStatus::TERLAMBAT,
                'label' => 'Terlambat',
                'badge_class' => 'danger',
            ],
            default => [
                'kode' => ProgressReportStatus::BELUM,
                'label' => 'Belum',
                'badge_class' => 'warning',
            ],
        };
    }

    private function outputStatus(Proposal $proposal): array
    {
        $grouped = $proposal->outputs->groupBy('type');

        return [
            'jurnal' => $this->outputTypeStatus($grouped->get('jurnal', collect())),
            'manuskrip' => $this->outputTypeStatus($grouped->get('manuskrip', collect())),
            'paten' => $this->outputTypeStatus($grouped->get('paten', collect())),
        ];
    }

    private function outputTypeStatus($outputs): array
    {
        $count = $outputs->count();

        return [
            'jumlah' => $count,
            'terkumpul' => $count > 0,
        ];
    }
}
