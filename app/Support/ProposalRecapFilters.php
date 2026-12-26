<?php

namespace App\Support;

use App\Models\ProposalCoreBiaya;
use App\Models\ProposalCoreIdentitas;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProposalRecapFilters
{
    public const SORT_COLUMNS = ['judul', 'ketua', 'skema', 'anggaran', 'tahun'];

    public const SORT_DIRECTIONS = ['asc', 'desc'];

    /**
     * Validasi dan normalisasi filter rekap proposal:
     * tahun, dosen (ketua), pencarian, dan urutan (whitelist).
     */
    public static function validate(Request $request, int $defaultPerPage = 10): array
    {
        $yearRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_scalar($value) || ! preg_match('/^\d{4}$/', (string) $value)) {
                $fail('Tahun wajib berupa angka 4 digit.');
            }
        };

        $columnRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || ! in_array(strtolower(trim($value)), self::SORT_COLUMNS, true)) {
                $fail('Kolom urutan tidak valid.');
            }
        };

        $directionRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || ! in_array(strtolower(trim($value)), self::SORT_DIRECTIONS, true)) {
                $fail('Arah urutan harus asc atau desc.');
            }
        };

        $acuanRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (AkreditasiFilter::normalize($value) === null) {
                $fail('Acuan akreditasi harus TS, TS-1, atau TS-2.');
            }
        };

        $rules = [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'tahun' => ['sometimes', 'nullable', $yearRule],
            'year' => ['sometimes', 'nullable', $yearRule],
            'acuan_akreditasi' => ['sometimes', 'nullable', $acuanRule],
            'acuan' => ['sometimes', 'nullable', $acuanRule],
            'akreditasi' => ['sometimes', 'nullable', $acuanRule],
            'periode_akreditasi' => ['sometimes', 'nullable', $acuanRule],
            'sort' => ['sometimes', 'nullable', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! preg_match('/^('.implode('|', self::SORT_COLUMNS).')(:(asc|desc))?$/i', trim($value))) {
                    $fail('Kolom urutan tidak valid.');
                }
            }],
            'order' => ['sometimes', 'nullable', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value)) {
                    $fail('Urutan tidak valid.');
                    return;
                }

                $normalized = strtolower(trim($value));

                if (! in_array($normalized, self::SORT_COLUMNS, true) && ! in_array($normalized, self::SORT_DIRECTIONS, true)) {
                    $fail('Urutan tidak valid.');
                }
            }],
        ];

        foreach (['dosen_id', 'dosen', 'ketua_id', 'user_id'] as $param) {
            $rules[$param] = ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')];
        }

        foreach (['sort_by', 'order_by', 'sort_column', 'column', 'kolom'] as $param) {
            $rules[$param] = ['sometimes', 'nullable', $columnRule];
        }

        foreach (['sort_dir', 'sort_direction', 'sort_order', 'order_dir', 'direction', 'dir', 'arah'] as $param) {
            $rules[$param] = ['sometimes', 'nullable', $directionRule];
        }

        $validated = $request->validate($rules);

        $year = $validated['tahun'] ?? $validated['year'] ?? null;
        $year = $year === null || $year === '' ? null : (int) $year;

        $acuan = null;
        foreach (['acuan_akreditasi', 'acuan', 'akreditasi', 'periode_akreditasi'] as $param) {
            if (isset($validated[$param]) && $validated[$param] !== '') {
                $acuan = AkreditasiFilter::normalize($validated[$param]);
                break;
            }
        }
        $acuanYear = AkreditasiFilter::yearFor($acuan);

        $dosenId = null;
        foreach (['dosen_id', 'dosen', 'ketua_id', 'user_id'] as $param) {
            if (isset($validated[$param]) && $validated[$param] !== '') {
                $dosenId = (int) $validated[$param];
                break;
            }
        }

        $search = $validated['search'] ?? null;
        $search = $search === null || trim((string) $search) === '' ? null : trim((string) $search);

        $sortColumn = null;
        foreach (['sort_by', 'order_by', 'sort_column', 'column', 'kolom'] as $param) {
            if (isset($validated[$param]) && $validated[$param] !== '') {
                $sortColumn = strtolower(trim((string) $validated[$param]));
                break;
            }
        }

        $sortDirection = null;

        if (isset($validated['sort']) && $validated['sort'] !== '') {
            $sortValue = strtolower(trim((string) $validated['sort']));
            $parts = explode(':', $sortValue, 2);
            $sortColumn = $sortColumn ?? $parts[0];
            if (isset($parts[1]) && $parts[1] !== '') {
                $sortDirection = $parts[1];
            }
        }

        if (isset($validated['order']) && $validated['order'] !== '') {
            $orderValue = strtolower(trim((string) $validated['order']));
            if (in_array($orderValue, self::SORT_COLUMNS, true)) {
                $sortColumn = $sortColumn ?? $orderValue;
            } else {
                $sortDirection = $sortDirection ?? $orderValue;
            }
        }

        foreach (['sort_dir', 'sort_direction', 'sort_order', 'order_dir', 'direction', 'dir', 'arah'] as $param) {
            if (isset($validated[$param]) && $validated[$param] !== '') {
                $sortDirection = strtolower(trim((string) $validated[$param]));
                break;
            }
        }

        if ($sortColumn === null) {
            $sortColumn = 'tahun';
            $sortDirection = $sortDirection ?? 'desc';
        }

        if ($sortDirection === null) {
            $sortDirection = 'asc';
        }

        return [
            'year' => $year,
            'acuan_akreditasi' => $acuan,
            'acuan_year' => $acuanYear,
            'dosen_id' => $dosenId,
            'search' => $search,
            'sort_column' => $sortColumn,
            'sort_direction' => $sortDirection,
            'per_page' => (int) ($validated['per_page'] ?? $defaultPerPage),
        ];
    }

    /**
     * Terapkan urutan berbasis whitelist kolom.
     */
    public static function applySort(Builder $query, string $column, string $direction): void
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        match ($column) {
            'judul' => $query->orderBy(
                ProposalCoreIdentitas::select('judul')
                    ->whereColumn('proposal_id', 'proposal.id')
                    ->limit(1),
                $direction
            ),
            'ketua' => $query->orderBy(
                User::select('name')
                    ->whereColumn('id', 'proposal.user_id')
                    ->limit(1),
                $direction
            ),
            'skema' => $query->orderBy(
                Skema::select('nama')
                    ->whereColumn('id', 'proposal.skema')
                    ->limit(1),
                $direction
            ),
            'anggaran' => $query->orderBy(
                ProposalCoreBiaya::selectRaw(
                    'COALESCE(honor_output, 0) + COALESCE(belanja_non_operasional, 0) + COALESCE(transportasi, 0) + COALESCE(lain_lain, 0)'
                )
                    ->whereColumn('proposal_id', 'proposal.id')
                    ->limit(1),
                $direction
            ),
            default => $query->orderBy('tahun_pelaksanaan', $direction),
        };

        $query->orderBy('id', $direction);
    }
}
