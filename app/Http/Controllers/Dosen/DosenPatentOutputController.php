<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DosenPatentOutputController extends Controller
{
    /**
     * Batas maksimal luaran paten per kegiatan.
     */
    private const MAX_PATENTS = 5;

    public function update(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('manageOutputs', $proposal), 403);

        $this->ensureProposalCanReceiveOutputs($proposal);

        $validated = $request->validate([
            'patents' => ['required', 'array', 'min:1', 'max:' . self::MAX_PATENTS],
            'patents.*.title' => ['required', 'string', 'max:255'],
            'patents.*.registration_number' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9\-\/\.\s]+$/',
            ],
            'patents.*.status' => ['required', 'string', 'max:100'],
        ], [
            'patents.required' => 'Minimal satu luaran paten wajib diisi.',
            'patents.array' => 'Luaran paten tidak valid.',
            'patents.min' => 'Minimal satu luaran paten wajib diisi.',
            'patents.max' => 'Maksimal ' . self::MAX_PATENTS . ' luaran paten dapat disimpan.',
            'patents.*.title.required' => 'Judul paten wajib diisi.',
            'patents.*.title.string' => 'Judul paten tidak valid.',
            'patents.*.title.max' => 'Judul paten maksimal 255 karakter.',
            'patents.*.registration_number.required' => 'Nomor pendaftaran paten wajib diisi.',
            'patents.*.registration_number.string' => 'Nomor pendaftaran paten tidak valid.',
            'patents.*.registration_number.max' => 'Nomor pendaftaran maksimal 100 karakter.',
            'patents.*.registration_number.regex' => 'Nomor pendaftaran hanya boleh mengandung huruf, angka, strip (-), garis miring (/), titik (.), dan spasi.',
            'patents.*.status.required' => 'Status paten wajib diisi.',
            'patents.*.status.string' => 'Status paten tidak valid.',
            'patents.*.status.max' => 'Status paten maksimal 100 karakter.',
        ]);

        DB::transaction(function () use ($proposal, $request, $validated): void {
            $proposal->outputs()->where('type', 'paten')->delete();

            foreach ($validated['patents'] as $item) {
                $proposal->outputs()->create([
                    'uploaded_by' => $request->user()->id,
                    'type' => 'paten',
                    'title' => trim($item['title']),
                    'journal_name' => trim($item['registration_number']),
                    'status' => trim($item['status']),
                    'url_or_doi' => null,
                ]);
            }
        });

        $patents = $proposal->outputs()->where('type', 'paten')->orderBy('id')->get();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'patents' => $patents->map(fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'registration_number' => $item->journal_name,
                    'status' => $item->status,
                ])->all(),
            ]);
        }

        return back()->with('success', 'Luaran paten berhasil disimpan.');
    }

    /**
     * Luaran paten hanya untuk proposal yang sudah memiliki laporan kemajuan.
     */
    private function ensureProposalCanReceiveOutputs(Proposal $proposal): void
    {
        if (! $proposal->progressReports()->exists()) {
            throw ValidationException::withMessages([
                'patents' => 'Luaran paten hanya dapat dicatat setelah laporan kemajuan diunggah.',
            ]);
        }
    }
}
