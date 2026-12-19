<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deadline;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AdminDeadlineController extends Controller
{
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
                        $fail('Atur tenggat laporan kemajuan terlebih dahulu sebelum menetapkan tenggat laporan akhir.');

                        return;
                    }

                    $tanggal = Carbon::parse($value)->startOfDay();

                    if ($tanggal->lt($progressDeadline->deadline_date->startOfDay())) {
                        $fail('Tanggal tenggat laporan akhir tidak boleh lebih awal dari tenggat laporan kemajuan ('
                            .$progressDeadline->deadline_date->toDateString().').');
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

    private function saveDeadline(string $type, string $date, int $userId): Deadline
    {
        return Deadline::query()->updateOrCreate(
            ['type' => $type],
            [
                'deadline_date' => $date,
                'set_by' => $userId,
            ]
        );
    }

    private function savedResponse(Deadline $deadline, string $message): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'type' => $deadline->type,
                'tanggal_tenggat' => $deadline->deadline_date->toDateString(),
                'diperbarui_pada' => $deadline->updated_at,
            ],
        ]);
    }
}
