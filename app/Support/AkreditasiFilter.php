<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class AkreditasiFilter
{
    public const VALUES = ['TS', 'TS-1', 'TS-2'];

    /**
     * Normalisasi nilai acuan akreditasi (TS, TS-1, TS-2).
     */
    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $normalized = strtoupper(trim($value));
        $normalized = str_replace(['_', ' '], '-', $normalized);

        if ($normalized === 'TS1') {
            $normalized = 'TS-1';
        } elseif ($normalized === 'TS2') {
            $normalized = 'TS-2';
        }

        return in_array($normalized, self::VALUES, true) ? $normalized : null;
    }

    /**
     * Tahun acuan dihitung dari tanggal sistem agar otomatis bergeser
     * ketika tahun akademik baru dimulai.
     */
    public static function academicYear(?Carbon $now = null): int
    {
        return (int) ($now ?? now())->year;
    }

    /**
     * Tahun proposal yang sesuai dengan acuan akreditasi terpilih.
     */
    public static function yearFor(?string $acuan, ?Carbon $now = null): ?int
    {
        if ($acuan === null) {
            return null;
        }

        $year = self::academicYear($now);

        return match ($acuan) {
            'TS' => $year,
            'TS-1' => $year - 1,
            'TS-2' => $year - 2,
            default => null,
        };
    }
}
