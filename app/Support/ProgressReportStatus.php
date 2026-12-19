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

        $sourceDate = $proposal->contract?->contract_date ?? $proposal->keputusan_pada;

        if ($sourceDate === null) {
            return null;
        }

        return Carbon::parse($sourceDate)->addDays(self::dueDays())->startOfDay();
    }

    public static function resolve(bool $hasReport, ?CarbonInterface $deadline, CarbonInterface $now): string
    {
        if ($hasReport) {
            return self::SUDAH;
        }

        if ($deadline !== null && $now->gt($deadline)) {
            return self::TERLAMBAT;
        }

        return self::BELUM;
    }
}
