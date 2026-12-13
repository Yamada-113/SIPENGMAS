<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DosenManuscriptOutputController extends Controller
{
    /**
     * Batas maksimal luaran manuskrip per kegiatan.
     */
    private const MAX_MANUSCRIPTS = 5;

    public function update(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('manageOutputs', $proposal), 403);

        $this->ensureProposalCanReceiveOutputs($proposal);

        $validated = $request->validate([
            'manuscripts' => ['required', 'array', 'min:1', 'max:' . self::MAX_MANUSCRIPTS],
            'manuscripts.*.title' => ['required', 'string', 'max:255'],
            'manuscripts.*.status' => ['required', 'string', 'max:100'],
        ], [
            'manuscripts.required' => 'Minimal satu luaran manuskrip wajib diisi.',
            'manuscripts.array' => 'Luaran manuskrip tidak valid.',
            'manuscripts.min' => 'Minimal satu luaran manuskrip wajib diisi.',
            'manuscripts.max' => 'Maksimal ' . self::MAX_MANUSCRIPTS . ' luaran manuskrip dapat disimpan.',
            'manuscripts.*.title.required' => 'Judul naskah manuskrip wajib diisi.',
            'manuscripts.*.title.string' => 'Judul naskah manuskrip tidak valid.',
            'manuscripts.*.title.max' => 'Judul naskah maksimal 255 karakter.',
            'manuscripts.*.status.required' => 'Status naskah manuskrip wajib diisi.',
            'manuscripts.*.status.string' => 'Status naskah manuskrip tidak valid.',
            'manuscripts.*.status.max' => 'Status naskah maksimal 100 karakter.',
        ]);

        DB::transaction(function () use ($proposal, $request, $validated): void {
            $proposal->outputs()->where('type', 'manuskrip')->delete();

            foreach ($validated['manuscripts'] as $item) {
                $proposal->outputs()->create([
                    'uploaded_by' => $request->user()->id,
                    'type' => 'manuskrip',
                    'title' => trim($item['title']),
                    'journal_name' => null,
                    'status' => trim($item['status']),
                    'url_or_doi' => null,
                ]);
            }
        });

        $manuscripts = $proposal->outputs()->where('type', 'manuskrip')->orderBy('id')->get();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'manuscripts' => $manuscripts->map(fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'status' => $item->status,
                ])->all(),
            ]);
        }

        return back()->with('success', 'Luaran manuskrip berhasil disimpan.');
    }

    /**
     * Luaran manuskrip hanya untuk proposal yang sudah memiliki laporan kemajuan.
     */
    private function ensureProposalCanReceiveOutputs(Proposal $proposal): void
    {
        if (! $proposal->progressReports()->exists()) {
            throw ValidationException::withMessages([
                'manuscripts' => 'Luaran manuskrip hanya dapat dicatat setelah laporan kemajuan diunggah.',
            ]);
        }
    }
}
