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
use Illuminate\View\View;

class AdminDeadlineController extends Controller
{
    public function index(): View
    {
        $deadlines = Deadline::query()
            ->whereIn('type', [Deadline::TYPE_PROGRESS_REPORT, Deadline::TYPE_FINAL_REPORT])
            ->get()
            ->keyBy('type');

        return view('admin.deadlines.index', compact('deadlines'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'progress_deadline' => ['required', 'date', 'after_or_equal:today'],
            'final_deadline' => ['required', 'date', 'after_or_equal:progress_deadline'],
        ], [
            'progress_deadline.required' => 'Tenggat laporan kemajuan wajib diisi.',
            'progress_deadline.date' => 'Tenggat laporan kemajuan harus berupa tanggal yang valid.',
            'progress_deadline.after_or_equal' => 'Tenggat laporan kemajuan tidak boleh sebelum hari ini.',
            'final_deadline.required' => 'Tenggat laporan akhir wajib diisi.',
            'final_deadline.date' => 'Tenggat laporan akhir harus berupa tanggal yang valid.',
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
        $validated = $request->validate([
            'deadline_date' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'deadline_date.required' => 'Tanggal tenggat laporan kemajuan wajib diisi.',
            'deadline_date.date' => 'Tanggal tenggat laporan kemajuan tidak valid.',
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
                'date',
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
