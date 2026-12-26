<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Deadline;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminDeadlineController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $deadlines = Deadline::query()
                ->with('announcement:id,title,kategori,tanggal_buka,tanggal_tutup')
                ->orderBy('deadline_date')
                ->orderBy('id')
                ->get()
                ->map(fn (Deadline $deadline): array => [
                    'id' => $deadline->id,
                    'type' => $deadline->type,
                    'announcement_id' => $deadline->announcement_id,
                    'deadline_date' => $deadline->deadline_date?->toDateString(),
                    'tanggal_tenggat' => $deadline->deadline_date?->toDateString(),
                    'set_by' => $deadline->set_by,
                ])
                ->values()
                ->all();

            return response()->json([
                'data' => $deadlines,
                'total' => count($deadlines),
                'message' => count($deadlines) === 0 ? 'Belum ada tenggat.' : null,
            ]);
        }

        $deadlines = Deadline::query()
            ->whereIn('type', [Deadline::TYPE_PROGRESS_REPORT, Deadline::TYPE_FINAL_REPORT])
            ->get()
            ->keyBy('type');

        return view('admin.deadlines.index', compact('deadlines'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in([
                Deadline::TYPE_PROPOSAL,
                Deadline::TYPE_PROGRESS_REPORT,
                Deadline::TYPE_FINAL_REPORT,
            ])],
            'deadline_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'announcement_id' => ['nullable', 'integer', 'exists:announcements,id'],
        ], [
            'type.required' => 'Jenis tenggat wajib diisi.',
            'type.in' => 'Jenis tenggat tidak valid.',
            'deadline_date.required' => 'Tanggal tenggat wajib diisi.',
            'deadline_date.date_format' => 'Tanggal tenggat harus berformat YYYY-MM-DD.',
            'deadline_date.after_or_equal' => 'Tanggal tenggat tidak boleh sebelum hari ini.',
            'announcement_id.exists' => 'Pengumuman call tidak ditemukan.',
        ]);

        $type = $validated['type'];
        $announcement = null;

        if ($type === Deadline::TYPE_PROPOSAL) {
            if (empty($validated['announcement_id'])) {
                throw ValidationException::withMessages([
                    'announcement_id' => 'Pengumuman call wajib dipilih untuk tenggat pengajuan proposal.',
                ]);
            }

            $announcement = Announcement::findOrFail($validated['announcement_id']);
            $this->ensureProposalDeadlineDate($announcement, $validated['deadline_date']);
        }

        if ($type === Deadline::TYPE_FINAL_REPORT) {
            $this->ensureFinalDeadlineDate($validated['deadline_date']);
        }

        $announcementId = $type === Deadline::TYPE_PROPOSAL ? $announcement->id : null;
        $deadline = Deadline::query()->firstOrNew([
            'type' => $type,
            'announcement_id' => $announcementId,
        ]);
        $wasRecentlyCreated = ! $deadline->exists;
        $deadline->deadline_date = $validated['deadline_date'];
        $deadline->set_by = $request->user()->id;
        $deadline->save();

        return response()->json([
            'success' => true,
            'message' => 'Tenggat berhasil disimpan.',
            'data' => [
                'id' => $deadline->id,
                'type' => $deadline->type,
                'announcement_id' => $deadline->announcement_id,
                'tanggal_tenggat' => $deadline->deadline_date->toDateString(),
            ],
        ], $wasRecentlyCreated ? 201 : 200);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'progress_deadline' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'final_deadline' => ['required', 'date_format:Y-m-d', 'after_or_equal:progress_deadline'],
        ], [
            'progress_deadline.required' => 'Tenggat laporan kemajuan wajib diisi.',
            'progress_deadline.date' => 'Tenggat laporan kemajuan harus berupa tanggal yang valid.',
            'progress_deadline.date_format' => 'Tenggat laporan kemajuan harus berformat YYYY-MM-DD.',
            'progress_deadline.after_or_equal' => 'Tenggat laporan kemajuan tidak boleh sebelum hari ini.',
            'final_deadline.required' => 'Tenggat laporan akhir wajib diisi.',
            'final_deadline.date' => 'Tenggat laporan akhir harus berupa tanggal yang valid.',
            'final_deadline.date_format' => 'Tenggat laporan akhir harus berformat YYYY-MM-DD.',
            'final_deadline.after_or_equal' => 'Tenggat laporan akhir tidak boleh lebih awal dari tenggat laporan kemajuan.',
        ]);

        DB::transaction(function () use ($validated, $request): void {
            Deadline::query()->updateOrCreate(
                ['type' => Deadline::TYPE_PROGRESS_REPORT],
                ['deadline_date' => $validated['progress_deadline'], 'set_by' => $request->user()->id]
            );

            Deadline::query()->updateOrCreate(
                ['type' => Deadline::TYPE_FINAL_REPORT],
                ['deadline_date' => $validated['final_deadline'], 'set_by' => $request->user()->id]
            );
        });

        return redirect()
            ->route('admin.deadlines.index')
            ->with('success', 'Tenggat laporan berhasil disimpan.');
    }

    public function updateProgressReport(Request $request): JsonResponse
    {
        $finalDeadline = Deadline::finalReport();

        $validated = $request->validate([
            'deadline_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                function (string $attribute, mixed $value, Closure $fail) use ($finalDeadline): void {
                    if ($finalDeadline === null) {
                        return;
                    }

                    $progressDate = Carbon::parse((string) $value)->startOfDay();
                    $finalDate = Carbon::parse($finalDeadline->deadline_date)->startOfDay();

                    if ($progressDate->gt($finalDate)) {
                        $fail('Tanggal tenggat laporan kemajuan tidak boleh setelah tenggat laporan akhir.');
                    }
                },
            ],
        ], [
            'deadline_date.required' => 'Tanggal tenggat laporan kemajuan wajib diisi.',
            'deadline_date.date' => 'Tanggal tenggat laporan kemajuan tidak valid.',
            'deadline_date.date_format' => 'Tanggal tenggat laporan kemajuan harus berformat YYYY-MM-DD.',
            'deadline_date.after_or_equal' => 'Tanggal tenggat laporan kemajuan tidak boleh sebelum hari ini.',
        ]);

        $deadline = $this->saveDeadline(
            Deadline::TYPE_PROGRESS_REPORT,
            $validated['deadline_date'],
            $request->user()->id
        );

        return $this->savedResponse($deadline, 'Tenggat laporan kemajuan berhasil disimpan.');
    }

    public function updateFinalReport(Request $request): JsonResponse
    {
        $progressDeadline = Deadline::progressReport();

        $validated = $request->validate([
            'deadline_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                function (string $attribute, mixed $value, Closure $fail) use ($progressDeadline): void {
                    if ($progressDeadline === null) {
                        $fail('Atur tenggat laporan kemajuan terlebih dahulu sebelum mengatur tenggat laporan akhir.');
                        return;
                    }

                    $finalDate = Carbon::parse((string) $value)->startOfDay();
                    $progressDate = Carbon::parse($progressDeadline->deadline_date)->startOfDay();

                    if ($finalDate->lt($progressDate)) {
                        $fail('Tanggal tenggat laporan akhir tidak boleh lebih awal dari tenggat laporan kemajuan.');
                    }
                },
            ],
        ], [
            'deadline_date.required' => 'Tanggal tenggat laporan akhir wajib diisi.',
            'deadline_date.date' => 'Tanggal tenggat laporan akhir tidak valid.',
            'deadline_date.date_format' => 'Tanggal tenggat laporan akhir harus berformat YYYY-MM-DD.',
            'deadline_date.after_or_equal' => 'Tanggal tenggat laporan akhir tidak boleh sebelum hari ini.',
        ]);

        $deadline = $this->saveDeadline(
            Deadline::TYPE_FINAL_REPORT,
            $validated['deadline_date'],
            $request->user()->id
        );

        return $this->savedResponse($deadline, 'Tenggat laporan akhir berhasil disimpan.');
    }

    public function updateProposal(Request $request, Announcement $announcement): JsonResponse
    {
        $tanggalBuka = $announcement->tanggal_buka?->format('Y-m-d');

        $rules = ['required', 'date_format:Y-m-d', 'after_or_equal:today'];
        if ($tanggalBuka) {
            $rules[] = 'after_or_equal:'.$tanggalBuka;
        }

        $validated = $request->validate([
            'deadline_date' => $rules,
        ], [
            'deadline_date.required' => 'Tanggal tenggat pengajuan proposal wajib diisi.',
            'deadline_date.date_format' => 'Tanggal tenggat pengajuan proposal harus berformat YYYY-MM-DD.',
            'deadline_date.after_or_equal' => 'Tanggal tenggat pengajuan proposal tidak boleh sebelum hari ini atau sebelum tanggal buka pendaftaran.',
        ]);

        $deadline = Deadline::query()->firstOrNew([
            'type' => Deadline::TYPE_PROPOSAL,
            'announcement_id' => $announcement->id,
        ]);
        $deadline->deadline_date = $validated['deadline_date'];
        $deadline->set_by = $request->user()->id;
        $deadline->save();

        return response()->json([
            'success' => true,
            'message' => 'Tenggat pengajuan proposal berhasil disimpan.',
            'data' => [
                'type' => $deadline->type,
                'announcement_id' => $announcement->id,
                'tanggal_tenggat' => $deadline->deadline_date->toDateString(),
            ],
        ]);
    }

    public function updateDeadline(Request $request, Deadline $deadline): JsonResponse
    {
        $validated = $request->validate([
            'deadline_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], [
            'deadline_date.required' => 'Tanggal tenggat wajib diisi.',
            'deadline_date.date_format' => 'Tanggal tenggat harus berformat YYYY-MM-DD.',
            'deadline_date.after_or_equal' => 'Tanggal tenggat tidak boleh sebelum hari ini.',
        ]);

        if ($deadline->type === Deadline::TYPE_PROPOSAL && $deadline->announcement) {
            $this->ensureProposalDeadlineDate($deadline->announcement, $validated['deadline_date']);
        }

        if ($deadline->type === Deadline::TYPE_FINAL_REPORT) {
            $this->ensureFinalDeadlineDate($validated['deadline_date']);
        }

        if ($deadline->type === Deadline::TYPE_PROGRESS_REPORT) {
            $finalDeadline = Deadline::finalReport();
            if ($finalDeadline !== null
                && Carbon::parse($validated['deadline_date'])->startOfDay()->gt(
                    Carbon::parse($finalDeadline->deadline_date)->startOfDay()
                )) {
                throw ValidationException::withMessages([
                    'deadline_date' => 'Tanggal tenggat laporan kemajuan tidak boleh setelah tenggat laporan akhir.',
                ]);
            }
        }

        $deadline->deadline_date = $validated['deadline_date'];
        $deadline->set_by = $request->user()->id;
        $deadline->save();

        return response()->json([
            'success' => true,
            'message' => 'Tenggat berhasil diperbarui.',
            'data' => [
                'id' => $deadline->id,
                'type' => $deadline->type,
                'announcement_id' => $deadline->announcement_id,
                'tanggal_tenggat' => $deadline->deadline_date->toDateString(),
            ],
        ]);
    }

    public function destroy(Deadline $deadline): JsonResponse
    {
        $deadline->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tenggat berhasil dihapus.',
        ]);
    }

    public function destroyProgressReport(): JsonResponse
    {
        Deadline::query()
            ->where('type', Deadline::TYPE_PROGRESS_REPORT)
            ->whereNull('announcement_id')
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tenggat laporan kemajuan berhasil dihapus.',
        ]);
    }

    public function destroyFinalReport(): JsonResponse
    {
        Deadline::query()
            ->where('type', Deadline::TYPE_FINAL_REPORT)
            ->whereNull('announcement_id')
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tenggat laporan akhir berhasil dihapus.',
        ]);
    }

    public function destroyProposal(Announcement $announcement): JsonResponse
    {
        Deadline::query()
            ->where('type', Deadline::TYPE_PROPOSAL)
            ->where('announcement_id', $announcement->id)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tenggat pengajuan proposal berhasil dihapus.',
        ]);
    }

    public function destroyByType(string $type): JsonResponse
    {
        if (! in_array($type, [
            Deadline::TYPE_PROPOSAL,
            Deadline::TYPE_PROGRESS_REPORT,
            Deadline::TYPE_FINAL_REPORT,
        ], true)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis tenggat tidak valid.',
            ]);
        }

        Deadline::query()
            ->where('type', $type)
            ->when($type !== Deadline::TYPE_PROPOSAL, fn ($query) => $query->whereNull('announcement_id'))
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tenggat berhasil dihapus.',
        ]);
    }

    private function ensureProposalDeadlineDate(Announcement $announcement, string $deadlineDate): void
    {
        $tanggalBuka = $announcement->tanggal_buka?->format('Y-m-d');

        if ($tanggalBuka && $deadlineDate < $tanggalBuka) {
            throw ValidationException::withMessages([
                'deadline_date' => 'Tanggal tenggat pengajuan proposal tidak boleh sebelum tanggal buka pendaftaran.',
            ]);
        }
    }

    private function ensureFinalDeadlineDate(string $deadlineDate): void
    {
        $progressDeadline = Deadline::progressReport();

        if ($progressDeadline === null) {
            throw ValidationException::withMessages([
                'deadline_date' => 'Atur tenggat laporan kemajuan terlebih dahulu sebelum mengatur tenggat laporan akhir.',
            ]);
        }

        if (Carbon::parse($deadlineDate)->startOfDay()->lt(
            Carbon::parse($progressDeadline->deadline_date)->startOfDay()
        )) {
            throw ValidationException::withMessages([
                'deadline_date' => 'Tanggal tenggat laporan akhir tidak boleh lebih awal dari tenggat laporan kemajuan.',
            ]);
        }
    }

    private function saveDeadline(string $type, string $deadlineDate, int $userId): Deadline
    {
        $deadline = Deadline::query()->firstOrNew([
            'type' => $type,
            'announcement_id' => null,
        ]);
        $deadline->deadline_date = $deadlineDate;
        $deadline->set_by = $userId;
        $deadline->save();

        return $deadline;
    }

    private function savedResponse(Deadline $deadline, string $message): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'type' => $deadline->type,
                'tanggal_tenggat' => $deadline->deadline_date->toDateString(),
            ],
        ]);
    }
}
