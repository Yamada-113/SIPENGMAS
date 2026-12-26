<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Deadline;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;

class DeadlineController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:proposal,laporan_kemajuan,laporan_akhir'],
            'status' => ['sometimes', 'in:mendekati_tenggat,terlambat,lewat_tenggat,selesai'],
            'proposal_id' => ['sometimes', 'nullable', 'integer'],
            'user_id' => ['sometimes', 'nullable', 'integer'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $actor = $request->user();
        $isMonitor = in_array($actor->role, ['Admin', 'Wakil Dekan 3', 'Wakil Dekan'], true);
        $today = Carbon::today();
        $graceThreshold = $this->reminderThreshold();

        $deadlines = Deadline::query()
            ->with('announcement')
            ->when(
                isset($validated['type']),
                fn ($query) => $query->where('type', $validated['type'])
            )
            ->orderBy('deadline_date')
            ->orderBy('id')
            ->get();

        $rows = collect();

        foreach ($deadlines as $deadline) {
            if ($deadline->type === Deadline::TYPE_PROPOSAL) {
                $rows = $rows->merge($this->proposalDeadlineRows(
                    $deadline,
                    $request,
                    $actor,
                    $isMonitor,
                    $today,
                    $graceThreshold,
                    $validated
                ));
            } else {
                $rows = $rows->merge($this->reportDeadlineRows(
                    $deadline,
                    $request,
                    $actor,
                    $isMonitor,
                    $today,
                    $graceThreshold,
                    $validated
                ));
            }
        }

        if (isset($validated['status'])) {
            $requestedStatus = $validated['status'] === 'lewat_tenggat' ? 'terlambat' : $validated['status'];
            $rows = $rows->where('status', $requestedStatus)->values();
        }

        $rows = $rows->values();
        $perPage = (int) ($validated['per_page'] ?? 20);
        $page = Paginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        );

        $isEmpty = $paginator->total() === 0;
        $message = $isEmpty ? 'Belum ada tenggat aktif.' : null;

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
            'message' => $message,
            'keterangan' => $message,
            'empty' => $isEmpty,
            'filters' => [
                'type' => $validated['type'] ?? null,
                'status' => $validated['status'] ?? null,
                'proposal_id' => $validated['proposal_id'] ?? null,
                'user_id' => $validated['user_id'] ?? null,
            ],
        ]);
    }

    private function reportDeadlineRows(
        Deadline $deadline,
        Request $request,
        User $actor,
        bool $isMonitor,
        Carbon $today,
        int $graceThreshold,
        array $filters
    ): array {
        $deadlineDate = Carbon::parse($deadline->deadline_date)->startOfDay();
        $query = Proposal::query()
            ->with(['user', 'identitas'])
            ->withCount('progressReports')
            ->where('status_keputusan', 'Didanai');

        if (! $isMonitor) {
            $query->where('user_id', $actor->id);
        } elseif (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (! empty($filters['proposal_id'])) {
            $query->where('id', $filters['proposal_id']);
        }

        $proposals = $query->orderBy('id')->get();

        if ($proposals->isEmpty()) {
            if (! $isMonitor && ! empty($filters['proposal_id'])) {
                return [];
            }

            return [
                $this->buildRow(
                    $deadline,
                    $deadlineDate,
                    $today,
                    $graceThreshold,
                    false,
                    null,
                    null
                ),
            ];
        }

        return $proposals
            ->map(function (Proposal $proposal) use ($deadline, $deadlineDate, $today, $graceThreshold): array {
                $completed = $deadline->type === Deadline::TYPE_PROGRESS_REPORT
                    ? (int) $proposal->progress_reports_count > 0
                    : $proposal->activity_completed_at !== null;

                return $this->buildRow(
                    $deadline,
                    $deadlineDate,
                    $today,
                    $graceThreshold,
                    $completed,
                    $proposal,
                    $proposal->user
                );
            })
            ->values()
            ->all();
    }

    private function proposalDeadlineRows(
        Deadline $deadline,
        Request $request,
        User $actor,
        bool $isMonitor,
        Carbon $today,
        int $graceThreshold,
        array $filters
    ): array {
        $deadlineDate = Carbon::parse($deadline->deadline_date)->startOfDay();
        $announcement = $deadline->announcement;

        if (! $announcement) {
            return [
                $this->buildRow($deadline, $deadlineDate, $today, $graceThreshold, false, null, null),
            ];
        }

        $usersQuery = User::query()->whereIn('role', ['Dosen', 'Dosen Pengusul']);

        if (! $isMonitor) {
            $usersQuery->where('id', $actor->id);
        } elseif (! empty($filters['user_id'])) {
            $usersQuery->where('id', $filters['user_id']);
        }

        $users = $usersQuery->orderBy('id')->get();

        if ($users->isEmpty()) {
            if (! $isMonitor) {
                $users = collect([$actor]);
            } else {
                return [
                    $this->buildRow(
                        $deadline,
                        $deadlineDate,
                        $today,
                        $graceThreshold,
                        false,
                        null,
                        null,
                        $announcement
                    ),
                ];
            }
        }

        return $users
            ->map(function (User $user) use (
                $deadline,
                $deadlineDate,
                $today,
                $graceThreshold,
                $announcement
            ): array {
                $completed = $this->hasSubmittedProposal($user, $announcement);

                return $this->buildRow(
                    $deadline,
                    $deadlineDate,
                    $today,
                    $graceThreshold,
                    $completed,
                    null,
                    $user,
                    $announcement
                );
            })
            ->values()
            ->all();
    }

    private function buildRow(
        Deadline $deadline,
        Carbon $deadlineDate,
        Carbon $today,
        int $graceThreshold,
        bool $completed,
        ?Proposal $proposal = null,
        ?User $targetUser = null,
        ?Announcement $announcement = null
    ): array {
        $daysLeft = (int) $today->diffInDays($deadlineDate, false);
        $status = $this->statusFor($completed, $daysLeft);
        $label = Deadline::labelFor($deadline->type);
        $announcement = $announcement ?? $deadline->announcement;

        return [
            'id' => $deadline->id,
            'deadline_id' => $deadline->id,
            'type' => $deadline->type,
            'tipe' => $deadline->type,
            'jenis' => $deadline->type,
            'label' => $label,
            'nama' => $label,
            'deadline_date' => $deadlineDate->toDateString(),
            'tanggal_tenggat' => $deadlineDate->toDateString(),
            'batas_waktu' => $deadlineDate->toDateString(),
            'days_left' => $daysLeft,
            'hari_tersisa' => $daysLeft,
            'status' => $status['code'],
            'status_tenggat' => $status['code'],
            'kode_status' => $status['code'],
            'kode' => $status['code'],
            'label_status' => $status['label'],
            'status_label' => $status['label'],
            'selesai' => $completed,
            'terlambat' => $status['code'] === 'terlambat',
            'lewat_tenggat' => $status['code'] === 'terlambat',
            'mendekati_tenggat' => $status['code'] === 'mendekati_tenggat',
            'dalam_periode_pengingat' => ! $completed
                && $daysLeft >= 0
                && $daysLeft <= $graceThreshold,
            'proposal_id' => $proposal?->id,
            'judul' => $proposal?->identitas?->judul,
            'pengusul_id' => $targetUser?->id ?? $proposal?->user_id,
            'user_id' => $targetUser?->id ?? $proposal?->user_id,
            'pengusul' => $targetUser?->name ?? $proposal?->user?->name,
            'announcement_id' => $deadline->announcement_id,
            'announcement' => $announcement ? [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'kategori' => $announcement->kategori,
            ] : null,
            'set_by' => $deadline->set_by,
        ];
    }

    /**
     * @return array{code: string, label: string}
     */
    private function statusFor(bool $completed, int $daysLeft): array
    {
        if ($completed) {
            return ['code' => 'selesai', 'label' => 'Selesai'];
        }

        if ($daysLeft < 0) {
            return ['code' => 'terlambat', 'label' => 'Terlambat'];
        }

        return ['code' => 'mendekati_tenggat', 'label' => 'Mendekati Tenggat'];
    }

    private function hasSubmittedProposal(User $user, Announcement $announcement): bool
    {
        return Proposal::query()
            ->where('user_id', $user->id)
            ->where(function ($query): void {
                $query->whereNotNull('submitted_at')
                    ->orWhere('status_progress', '>=', 1);
            })
            ->when($announcement->kategori, fn ($query) => $query->where('kategori', $announcement->kategori))
            ->exists();
    }

    private function reminderThreshold(): int
    {
        $configured = config('sipengmas.deadline_reminder_days');
        if ($configured === null) {
            $configured = config('sipengmas.reminder_days', [7, 3, 1]);
        }

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (! is_array($configured) || $configured === []) {
            return 7;
        }

        $days = collect($configured)
            ->map(fn ($day): int => (int) $day)
            ->filter(fn (int $day): bool => $day >= 0);

        return $days->isEmpty() ? 7 : (int) $days->max();
    }
}
