<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DosenJournalOutputController extends Controller
{
    /**
     * Batas maksimal luaran jurnal per kegiatan.
     */
    private const MAX_JOURNALS = 5;

    public function update(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('manageOutputs', $proposal), 403);

        $this->ensureProposalCanReceiveOutputs($proposal);

        $validated = $request->validate([
            'journals' => ['required', 'array', 'min:1', 'max:' . self::MAX_JOURNALS],
            'journals.*.title' => ['required', 'string', 'max:255'],
            'journals.*.journal_name' => ['required', 'string', 'max:255'],
            'journals.*.status' => ['required', 'string', 'max:100'],
            'journals.*.url_or_doi' => [
                'required',
                'string',
                'max:2048',
                $this->urlOrDoiRule(),
            ],
        ], [
            'journals.required' => 'Minimal satu luaran jurnal wajib diisi.',
            'journals.array' => 'Luaran jurnal tidak valid.',
            'journals.min' => 'Minimal satu luaran jurnal wajib diisi.',
            'journals.max' => 'Maksimal ' . self::MAX_JOURNALS . ' luaran jurnal dapat disimpan.',
            'journals.*.title.required' => 'Judul artikel jurnal wajib diisi.',
            'journals.*.journal_name.required' => 'Nama jurnal wajib diisi.',
            'journals.*.status.required' => 'Status terbit jurnal wajib diisi.',
            'journals.*.url_or_doi.required' => 'Tautan atau DOI jurnal wajib diisi.',
            'journals.*.url_or_doi.string' => 'Tautan atau DOI jurnal tidak valid.',
            'journals.*.url_or_doi.max' => 'Tautan atau DOI maksimal 2048 karakter.',
        ]);

        DB::transaction(function () use ($proposal, $request, $validated): void {
            $proposal->outputs()->where('type', 'jurnal')->delete();

            foreach ($validated['journals'] as $item) {
                $proposal->outputs()->create([
                    'uploaded_by' => $request->user()->id,
                    'type' => 'jurnal',
                    'title' => trim($item['title']),
                    'journal_name' => trim($item['journal_name']),
                    'status' => trim($item['status']),
                    'url_or_doi' => trim($item['url_or_doi']),
                ]);
            }
        });

        $journals = $proposal->outputs()->where('type', 'jurnal')->orderBy('id')->get();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'journals' => $journals->map(fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'journal_name' => $item->journal_name,
                    'status' => $item->status,
                    'url_or_doi' => $item->url_or_doi,
                ])->all(),
            ]);
        }

        return back()->with('success', 'Luaran jurnal berhasil disimpan.');
    }

    /**
     * Validasi URL valid atau format DOI valid (misal 10.xxxx/...).
     */
    private function urlOrDoiRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                $fail('Tautan atau DOI jurnal harus berupa teks yang valid.');
                return;
            }

            $trimmed = trim($value);
            if ($trimmed === '') {
                $fail('Tautan atau DOI jurnal wajib diisi.');
                return;
            }

            $isUrl = filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
            $isDoi = preg_match('/^10\.\d{4,9}\/[-._;()\/:A-Z0-9]+$/i', $trimmed) === 1
                || preg_match('/^doi\.org\/10\.\d{4,9}\/.+$/i', $trimmed) === 1;

            if (! $isUrl && ! $isDoi) {
                $fail('Tautan atau DOI jurnal harus berupa URL yang valid atau format DOI yang benar.');
            }
        };
    }

    /**
     * Luaran jurnal hanya untuk proposal yang sudah memiliki laporan kemajuan.
     */
    private function ensureProposalCanReceiveOutputs(Proposal $proposal): void
    {
        if (! $proposal->progressReports()->exists()) {
            throw ValidationException::withMessages([
                'journals' => 'Luaran jurnal hanya dapat dicatat setelah laporan kemajuan diunggah.',
            ]);
        }
    }
}
