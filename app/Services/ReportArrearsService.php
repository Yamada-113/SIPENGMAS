<?php

namespace App\Services;

use App\Models\Proposal;
use Illuminate\Support\Collection;

class ReportArrearsService
{
    /**
     * Kegiatan Didanai milik pengusul yang laporan kemajuan atau laporan
     * akhirnya belum diunggah.
     *
     * Mengembalikan array peringatan yang siap ditampilkan pada form/response.
     * Pemeriksaan ini bersifat peringatan dan tidak memblokir pengajuan.
     */
    public static function forUser(int|string|null $userId): array
    {
        if ($userId === null || $userId === '') {
            return [];
        }

        $proposals = Proposal::query()
            ->where('user_id', $userId)
            ->where('status_keputusan', 'Didanai')
            ->with(['identitas:id,proposal_id,judul'])
            ->withCount(['progressReports', 'finalReports'])
            ->orderBy('id')
            ->get();

        $warnings = [];

        foreach ($proposals as $proposal) {
            $missing = [];

            if ((int) $proposal->progress_reports_count === 0) {
                $missing[] = 'laporan_kemajuan';
            }

            if ((int) $proposal->final_reports_count === 0) {
                $missing[] = 'laporan_akhir';
            }

            if ($missing === []) {
                continue;
            }

            $labels = Collection::make($missing)
                ->map(fn (string $item): string => $item === 'laporan_kemajuan'
                    ? 'laporan kemajuan'
                    : 'laporan akhir')
                ->implode(' dan ');

            $judul = $proposal->identitas?->judul ?: 'Proposal #'.$proposal->id;
            $message = 'Peringatan: '.$labels.' untuk kegiatan "'.$judul.'" belum diunggah.';

            $warnings[] = [
                'proposal_id' => $proposal->id,
                'judul' => $judul,
                'tahun_pelaksanaan' => $proposal->tahun_pelaksanaan,
                'missing' => $missing,
                'laporan_kemajuan_belum_diunggah' => in_array('laporan_kemajuan', $missing, true),
                'laporan_akhir_belum_diunggah' => in_array('laporan_akhir', $missing, true),
                'message' => $message,
                'pesan' => $message,
            ];
        }

        return $warnings;
    }

    /**
     * Daftar pesan peringatan saja untuk ditampilkan di view.
     */
    public static function messages(int|string|null $userId): array
    {
        return array_column(self::forUser($userId), 'message');
    }
}
