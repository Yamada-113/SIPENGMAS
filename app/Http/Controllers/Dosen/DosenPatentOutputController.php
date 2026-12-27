<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Closure;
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
            'patents.*.doi' => ['nullable', 'string', 'max:255', $this->doiRule()],
            'patents.*.url' => ['nullable', 'string', 'max:2048', $this->urlRule()],
            'patents.*.publication_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:1900-01-01',
                'before_or_equal:today',
            ],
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
                $doi = $this->normalizeDoi($item['doi'] ?? null);
                $url = isset($item['url']) && trim((string) $item['url']) !== ''
                    ? trim((string) $item['url'])
                    : null;

                $proposal->outputs()->create([
                    'uploaded_by' => $request->user()->id,
                    'type' => 'paten',
                    'title' => trim($item['title']),
                    'journal_name' => trim($item['registration_number']),
                    'status' => trim($item['status']),
                    'url_or_doi' => $url ?: ($doi ? 'https://doi.org/'.$doi : null),
                    'doi' => $doi,
                    'url' => $url,
                    'publication_date' => $item['publication_date'] ?? null,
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
                    'doi' => $item->doi,
                    'url' => $item->url,
                    'publication_date' => $item->publication_date?->format('Y-m-d'),
                ])->all(),
            ]);
        }

        return back()->with('success', 'Luaran paten berhasil disimpan.');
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
                $fail('Format DOI paten tidak valid.');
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
                $fail('Tautan paten harus berupa URL http atau https yang valid.');
            }
        };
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
