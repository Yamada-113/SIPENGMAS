<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deadline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDeadlineController extends Controller
{
    public function index(): View
    {
        $deadlines = Deadline::query()->get()->keyBy('type');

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
                ['due_date' => $validated['progress_deadline'], 'set_by' => $request->user()->id]
            );
            Deadline::query()->updateOrCreate(
                ['type' => Deadline::TYPE_FINAL_REPORT],
                ['due_date' => $validated['final_deadline'], 'set_by' => $request->user()->id]
            );
        });

        return redirect()
            ->route('admin.deadlines.index')
            ->with('success', 'Tenggat laporan berhasil diperbarui.');
    }
}
