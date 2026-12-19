<?php

namespace App\Support;

use App\Models\Deadline;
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
     * Batas waktu laporan: tenggat Admin (jika diberikan) lebih dulu, lalu
     * tanggal kontrak + N hari, fallback tanggal keputusan.
     *
     * Pemanggil yang memproses banyak proposal sebaiknya mengambil
     * Deadline::progressReport() sekali dan mengopernya agar tidak query
     * berulang untuk tenggat yang sama.
     */
    public static function deadlineFor(Proposal $proposal, ?Deadline $adminDeadline = null): ?Carbon
    {
        if ($adminDeadline !== null) {
            return Carbon::parse($adminDeadline->deadline_date)->startOfDay();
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
        ?Deadline $adminDeadline = null
    ): string {
        $reportCount = (int) ($proposal->progress_reports_count ?? $proposal->progressReports()->count());

        if ($reportCount > 0) {
            return self::SUDAH;
        }

        $deadline = self::deadlineFor($proposal, $adminDeadline);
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
