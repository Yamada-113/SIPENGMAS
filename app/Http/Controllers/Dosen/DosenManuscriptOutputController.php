<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Closure;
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
            'manuscripts.*.doi' => ['nullable', 'string', 'max:255', $this->doiRule()],
            'manuscripts.*.url' => ['nullable', 'string', 'max:2048', $this->urlRule()],
            'manuscripts.*.publication_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:1900-01-01',
                'before_or_equal:today',
            ],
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
                $doi = $this->normalizeDoi($item['doi'] ?? null);
                $url = isset($item['url']) && trim((string) $item['url']) !== ''
                    ? trim((string) $item['url'])
                    : null;

                $proposal->outputs()->create([
                    'uploaded_by' => $request->user()->id,
                    'type' => 'manuskrip',
                    'title' => trim($item['title']),
                    'journal_name' => null,
                    'status' => trim($item['status']),
                    'url_or_doi' => $url ?: ($doi ? 'https://doi.org/'.$doi : null),
                    'doi' => $doi,
                    'url' => $url,
                    'publication_date' => $item['publication_date'] ?? null,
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
                    'doi' => $item->doi,
                    'url' => $item->url,
                    'publication_date' => $item->publication_date?->format('Y-m-d'),
                ])->all(),
            ]);
        }

        return back()->with('success', 'Luaran manuskrip berhasil disimpan.');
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
                $fail('Format DOI manuskrip tidak valid.');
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
                $fail('Tautan manuskrip harus berupa URL http atau https yang valid.');
            }
        };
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
