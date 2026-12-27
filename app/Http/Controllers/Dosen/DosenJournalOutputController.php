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
            'journals.*.doi' => ['nullable', 'string', 'max:255', $this->doiRule()],
            'journals.*.url' => ['nullable', 'string', 'max:2048', $this->urlRule()],
            'journals.*.publication_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:1900-01-01',
                'before_or_equal:today',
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
            'journals.*.publication_date.date_format' => 'Tanggal terbit harus berformat YYYY-MM-DD.',
            'journals.*.publication_date.before_or_equal' => 'Tanggal terbit tidak boleh berada di masa depan.',
        ]);

        DB::transaction(function () use ($proposal, $request, $validated): void {
            $proposal->outputs()->where('type', 'jurnal')->delete();

            foreach ($validated['journals'] as $item) {
                $doi = $this->normalizeDoi($item['doi'] ?? null)
                    ?? $this->normalizeDoi($item['url_or_doi'] ?? null);
                $url = isset($item['url']) && $this->isValidUrl($item['url'])
                    ? trim($item['url'])
                    : (($item['url_or_doi'] ?? null) && $this->normalizeDoi($item['url_or_doi'] ?? null) === null
                        ? trim($item['url_or_doi'])
                        : null);

                $proposal->outputs()->create([
                    'uploaded_by' => $request->user()->id,
                    'type' => 'jurnal',
                    'title' => trim($item['title']),
                    'journal_name' => trim($item['journal_name']),
                    'status' => trim($item['status']),
                    'url_or_doi' => trim($item['url_or_doi']),
                    'doi' => $doi,
                    'url' => $url,
                    'publication_date' => $item['publication_date'] ?? null,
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
                    'doi' => $item->doi,
                    'url' => $item->url,
                    'publication_date' => $item->publication_date?->format('Y-m-d'),
                ])->all(),
            ]);
        }

        return back()->with('success', 'Luaran jurnal berhasil disimpan.');
    }

    private function normalizeDoi(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $trimmed = preg_replace('/^(?:https?:\/\/)?(?:dx\.)?doi\.org\//i', '', $trimmed) ?? $trimmed;

        return preg_match('/^10\.\d{4,9}\/[-._;()\/:A-Za-z0-9]+$/', $trimmed) === 1
            ? $trimmed
            : null;
    }

    private function isValidUrl(?string $value): bool
    {
        if (! is_string($value) || trim($value) === '') {
            return false;
        }

        $validUrl = filter_var(trim($value), FILTER_VALIDATE_URL) !== false;
        $scheme = $validUrl ? strtolower((string) parse_url(trim($value), PHP_URL_SCHEME)) : '';
        $host = $validUrl ? (string) parse_url(trim($value), PHP_URL_HOST) : '';

        return $validUrl && in_array($scheme, ['http', 'https'], true) && $host !== '';
    }

    private function doiRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || $this->normalizeDoi($value) === null) {
                $fail('Format DOI jurnal tidak valid.');
            }
        };
    }

    private function urlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! $this->isValidUrl($value)) {
                $fail('Tautan jurnal harus berupa URL http atau https yang valid.');
            }
        };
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
