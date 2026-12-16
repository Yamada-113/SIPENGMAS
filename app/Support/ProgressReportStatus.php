<?php

namespace App\Support;

use App\Models\Proposal;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ProgressReportStatus
{
    public const SUDAH = 'sudah';

    public const BELUM = 'belum';

    public const TERLAMBAT = 'terlambat';

    /**
     * Jumlah hari setelah kontrak/keputusan sebelum laporan dianggap terlambat.
     */
    public static function dueDays(): int
    {
        return max(1, (int) config('sipengmas.progress_report_due_days', 30));
    }

    /**
     * Batas waktu laporan: tanggal kontrak + N hari, fallback tanggal keputusan.
     */
    public static function deadlineFor(
        Proposal $proposal,
        ?CarbonInterface $configuredDeadline = null
    ): ?Carbon {
        if ($configuredDeadline !== null) {
            return Carbon::parse($configuredDeadline)->startOfDay();
        }

        $source = $proposal->contract?->contract_date ?? $proposal->keputusan_pada;

        if ($source === null) {
            return null;
        }

        return Carbon::parse($source)->startOfDay()->addDays(self::dueDays());
    }

    /**
     * Sudah = ada laporan; Terlambat = belum ada dan sudah lewat batas; Belum = selainnya.
     */
    public static function for(
        Proposal $proposal,
        ?CarbonInterface $now = null,
        ?CarbonInterface $configuredDeadline = null
    ): string {
        $reportCount = (int) ($proposal->progress_reports_count ?? $proposal->progressReports()->count());

        if ($reportCount > 0) {
            return self::SUDAH;
        }

        $deadline = self::deadlineFor($proposal, $configuredDeadline);
        $today = ($now ?? now())->toDateString();

        if ($deadline !== null && $today > $deadline->toDateString()) {
            return self::TERLAMBAT;
        }

        return self::BELUM;
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::SUDAH => 'Sudah',
            self::TERLAMBAT => 'Terlambat',
            default => 'Belum',
        };
    }
}
