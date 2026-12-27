<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Output;
use App\Models\Proposal;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DosenOutputController extends Controller
{
    /**
     * Alias status luaran (case-insensitive) ke label baku.
     */
    private const STATUS_ALIASES = [
        'draft' => 'Draft',
        'draf' => 'Draft',
        'submitted' => 'Submitted',
        'diajukan' => 'Submitted',
        'review' => 'Review',
        'in review' => 'Review',
        'under review' => 'Under Review',
        'dalam review' => 'Under Review',
        'accepted' => 'Accepted',
        'diterima' => 'Accepted',
        'disetujui' => 'Accepted',
        'published' => 'Published',
        'terbit' => 'Published',
        'dipublikasikan' => 'Published',
        'terpublikasi' => 'Published',
        'revisi' => 'Revisi',
        'revision' => 'Revisi',
        'rejected' => 'Ditolak',
        'ditolak' => 'Ditolak',
        'pending' => 'Pending',
        'menunggu' => 'Pending',
        'registered' => 'Registered',
        'terdaftar' => 'Terdaftar',
        'granted' => 'Granted',
        'diberikan' => 'Granted',
    ];

    /**
     * Status yang valid untuk masing-masing jenis luaran.
     */
    private const STATUS_BY_TYPE = [
        'jurnal' => ['Draft', 'Submitted', 'Review', 'Under Review', 'Accepted', 'Published', 'Revisi', 'Ditolak'],
        'manuskrip' => ['Draft', 'Submitted', 'Review', 'Under Review', 'Accepted', 'Published', 'Revisi', 'Ditolak'],
        'paten' => ['Pending', 'Registered', 'Terdaftar', 'Granted', 'Published', 'Revisi', 'Ditolak'],
    ];

    /**
     * Alias nama field input ke nama kolom baku.
     */
    private const FIELD_ALIASES = [
        'status' => ['status_luaran', 'status_publikasi'],
        'doi' => ['doi_publikasi'],
        'url' => ['tautan', 'link', 'url_publikasi', 'tautan_publikasi', 'link_publikasi'],
        'publication_date' => [
            'tanggal_terbit',
            'tanggal_publikasi',
            'terbit_pada',
            'published_at',
            'tanggal_publish',
        ],
    ];

    public function update(Request $request, Proposal $proposal, Output $output)
    {
        abort_unless($output->proposal_id === $proposal->id, 404);
        abort_unless($request->user()->can('manageOutputs', $proposal), 403);

        $providedAliases = [];
        foreach (self::FIELD_ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                if ($request->exists($alias)) {
                    $providedAliases[$canonical][] = $alias;
                    break;
                }
            }
        }

        $this->normalizeInput($request, $output);

        if (! $request->exists('status')
            && ! $request->exists('doi')
            && ! $request->exists('url')
            && ! $request->exists('url_or_doi')
            && ! $request->exists('publication_date')) {
            throw ValidationException::withMessages([
                'status' => 'Minimal satu data luaran (status, DOI, tautan, atau tanggal terbit) wajib diisi.',
            ]);
        }

        try {
            $validated = $request->validate([
            'status' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail) use ($output): void {
                    if (! is_string($value) || $this->canonicalStatus($value, $output->type) === null) {
                        $fail('Status luaran tidak valid. Gunakan salah satu status yang tersedia.');
                    }
                },
            ],
            'doi' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                $this->doiRule(),
            ],
            'url' => [
                'sometimes',
                'nullable',
                'string',
                'max:2048',
                $this->urlRule(),
            ],
            'url_or_doi' => [
                'sometimes',
                'nullable',
                'string',
                'max:2048',
                $this->urlOrDoiRule(),
            ],
            'publication_date' => [
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:1900-01-01',
                'before_or_equal:today',
            ],
        ], [
            'status.required' => 'Status luaran wajib diisi.',
            'status.string' => 'Status luaran tidak valid.',
            'status.max' => 'Status luaran maksimal 100 karakter.',
            'doi.string' => 'DOI harus berupa teks yang valid.',
            'doi.max' => 'DOI maksimal 255 karakter.',
            'url.string' => 'Tautan publikasi tidak valid.',
            'url.max' => 'Tautan publikasi maksimal 2048 karakter.',
            'url_or_doi.string' => 'Tautan atau DOI tidak valid.',
            'url_or_doi.max' => 'Tautan atau DOI maksimal 2048 karakter.',
            'publication_date.date_format' => 'Tanggal terbit harus berformat YYYY-MM-DD.',
            'publication_date.after_or_equal' => 'Tanggal terbit tidak boleh sebelum tahun 1900.',
            'publication_date.before_or_equal' => 'Tanggal terbit tidak boleh berada di masa depan.',
            ]);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            foreach ($providedAliases as $canonical => $aliases) {
                if (! isset($errors[$canonical])) {
                    continue;
                }

                foreach ($aliases as $alias) {
                    $errors[$alias] ??= $errors[$canonical];
                }
            }

            throw ValidationException::withMessages($errors);
        }

        $updates = [];

        if (array_key_exists('status', $validated)) {
            $updates['status'] = $this->canonicalStatus($validated['status'], $output->type);
        }
        if (array_key_exists('doi', $validated)) {
            $updates['doi'] = $this->normalizeDoi($validated['doi']);
        }
        if (array_key_exists('url', $validated)) {
            $updates['url'] = $validated['url'] !== null && trim($validated['url']) !== ''
                ? trim($validated['url'])
                : null;
        }
        if (array_key_exists('publication_date', $validated)) {
            $updates['publication_date'] = $validated['publication_date'];
        }

        if (array_key_exists('doi', $updates) || array_key_exists('url', $updates)) {
            $newDoi = array_key_exists('doi', $updates) ? $updates['doi'] : $output->doi;
            $newUrl = array_key_exists('url', $updates) ? $updates['url'] : $output->url;
            $updates['url_or_doi'] = $newUrl ?: ($newDoi ? 'https://doi.org/'.$newDoi : null);
        }

        $before = $this->snapshot($output);

        DB::transaction(function () use ($request, $proposal, $output, $updates, $before): void {
            $output->update($updates);

            $fresh = $output->fresh();
            $after = $this->snapshot($fresh);
            $changes = [];

            foreach ($after as $field => $value) {
                if ($before[$field] !== $value) {
                    $changes[$field] = ['lama' => $before[$field], 'baru' => $value];
                }
            }

            if ($changes === []) {
                return;
            }

            ActivityLog::record(
                $request->user(),
                'output.updated',
                'Status/data publikasi luaran "'.$fresh->title.'" diperbarui.',
                $fresh,
                [
                    'proposal_id' => $proposal->id,
                    'output_id' => $fresh->id,
                    'type' => $fresh->type,
                    'perubahan' => $changes,
                    'status_lama' => $before['status'],
                    'status_baru' => $after['status'],
                    'data_lama' => $before,
                    'data_baru' => $after,
                ]
            );
        });

        $fresh = $output->fresh();
        $presented = $this->present($fresh);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status dan data publikasi luaran berhasil diperbarui.',
                'data' => $presented,
                'output' => $presented,
                'luaran' => $presented,
            ]);
        }

        return back()->with('success', 'Status dan data publikasi luaran berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Proposal $proposal, Output $output)
    {
        return $this->update($request, $proposal, $output);
    }

    public function updatePublication(Request $request, Proposal $proposal, Output $output)
    {
        return $this->update($request, $proposal, $output);
    }

    public function history(Request $request, Proposal $proposal, Output $output): JsonResponse
    {
        abort_unless($output->proposal_id === $proposal->id, 404);
        abort_unless($request->user()->can('manageOutputs', $proposal), 403);

        $logs = ActivityLog::query()
            ->where('subject_type', Output::class)
            ->where('subject_id', $output->id)
            ->latest('id')
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'properties' => $log->properties,
                'user_id' => $log->user_id,
                'created_at' => $log->created_at,
            ])
            ->values();

        return response()->json([
            'data' => $logs,
            'riwayat' => $logs,
            'history' => $logs,
            'total' => $logs->count(),
        ]);
    }

    private function normalizeInput(Request $request, Output $output): void
    {
        foreach (self::FIELD_ALIASES as $canonical => $list) {
            if ($request->exists($canonical)) {
                continue;
            }

            foreach ($list as $alias) {
                if ($request->exists($alias)) {
                    $request->merge([$canonical => $request->input($alias)]);
                    break;
                }
            }
        }

        if ($request->exists('url_or_doi') && ! $request->exists('doi') && ! $request->exists('url')) {
            $value = $request->input('url_or_doi');
            if (is_string($value) && trim($value) !== '') {
                $trimmed = trim($value);
                $isDoi = $this->normalizeDoi($trimmed) !== null;
                $request->merge($isDoi ? ['doi' => $trimmed] : ['url' => $trimmed]);
            }
        }

        foreach (['status', 'doi', 'url', 'url_or_doi', 'publication_date'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => trim($request->input($field))]);
            }
        }

        if (is_string($request->input('status'))) {
            $canonical = $this->canonicalStatus($request->input('status'), $output->type);
            if ($canonical !== null) {
                $request->merge(['status' => $canonical]);
            }
        }
    }

    private function canonicalStatus(?string $status, ?string $type = null): ?string
    {
        if (! is_string($status)) {
            return null;
        }

        $normalized = mb_strtolower(preg_replace('/\s+/', ' ', trim($status)) ?? trim($status));
        $canonical = self::STATUS_ALIASES[$normalized] ?? null;

        if ($canonical === null) {
            return null;
        }

        $allowed = self::STATUS_BY_TYPE[$type] ?? array_values(array_unique(array_merge(...array_values(self::STATUS_BY_TYPE))));

        return in_array($canonical, $allowed, true) ? $canonical : null;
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

    private function doiRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || $this->normalizeDoi($value) === null) {
                $fail('Format DOI tidak valid. Contoh: 10.1234/abcd atau https://doi.org/10.1234/abcd.');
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
                $fail('Tautan publikasi harus berupa URL http atau https yang valid.');
            }
        };
    }

    private function urlOrDoiRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value)
                || ($this->isValidUrl($value) === false && $this->normalizeDoi($value) === null)) {
                $fail('Tautan atau DOI harus berupa URL yang valid atau format DOI yang benar.');
            }
        };
    }

    private function isValidUrl(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $validUrl = filter_var($value, FILTER_VALIDATE_URL) !== false;
        $scheme = $validUrl ? strtolower((string) parse_url($value, PHP_URL_SCHEME)) : '';
        $host = $validUrl ? (string) parse_url($value, PHP_URL_HOST) : '';

        return $validUrl && in_array($scheme, ['http', 'https'], true) && $host !== '';
    }

    private function snapshot(Output $output): array
    {
        return [
            'status' => $output->status,
            'doi' => $output->doi,
            'url' => $output->url,
            'url_or_doi' => $output->url_or_doi,
            'publication_date' => $output->publication_date?->format('Y-m-d'),
        ];
    }

    private function present(Output $output): array
    {
        $publicationDate = $output->publication_date?->format('Y-m-d');
        $doi = $output->doi ?? $this->extractDoiFromLegacy($output->url_or_doi);
        $url = $output->url ?? $this->extractUrlFromLegacy($output->url_or_doi);

        return [
            'id' => $output->id,
            'proposal_id' => $output->proposal_id,
            'type' => $output->type,
            'title' => $output->title,
            'journal_name' => $output->journal_name,
            'status' => $output->status,
            'doi' => $doi,
            'url' => $url,
            'tautan' => $url,
            'url_or_doi' => $output->url_or_doi,
            'publication_date' => $publicationDate,
            'tanggal_terbit' => $publicationDate,
            'updated_at' => $output->updated_at,
        ];
    }

    private function extractDoiFromLegacy(?string $value): ?string
    {
        return $value !== null ? $this->normalizeDoi($value) : null;
    }

    private function extractUrlFromLegacy(?string $value): ?string
    {
        if ($value === null || $this->normalizeDoi($value) !== null) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_URL) !== false ? $value : null;
    }
}
