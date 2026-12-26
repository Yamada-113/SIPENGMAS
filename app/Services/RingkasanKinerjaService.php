<?php

namespace App\Services;

use App\Models\Output;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RingkasanKinerjaService
{
    /**
     * Ringkasan capaian untuk satu dosen berdasarkan data kegiatan pengusul.
     */
    public function summaryForUser(int $userId, array $filters = []): array
    {
        $proposals = $this->proposalQuery([$userId], $filters)->get();
        $summary = $this->summarize($proposals);

        $outputTypeCounts = $proposals->isEmpty()
            ? collect()
            : Output::query()
                ->whereIn('proposal_id', $proposals->pluck('id'))
                ->selectRaw('type, COUNT(*) as total')
                ->groupBy('type')
                ->pluck('total', 'type');

        $summary['luaran_detail'] = [
            'jurnal' => (int) ($outputTypeCounts['jurnal'] ?? 0),
            'manuskrip' => (int) ($outputTypeCounts['manuskrip'] ?? 0),
            'paten' => (int) ($outputTypeCounts['paten'] ?? 0),
        ];

        return $summary;
    }

    /**
     * Ringkasan kinerja untuk seluruh dosen yang diberikan.
     */
    public function rowsForUsers(Collection $users, array $filters = []): array
    {
        if ($users->isEmpty()) {
            return [];
        }

        $proposals = $this->proposalQuery($users->pluck('id')->all(), $filters)->get();
        $grouped = $proposals->groupBy('user_id');

        return $users->map(function (User $user) use ($grouped): array {
            $summary = $this->summarize($grouped->get($user->id, collect()));

            return array_merge([
                'user_id' => $user->id,
                'dosen_id' => $user->id,
                'nama' => $user->name,
                'name' => $user->name,
                'nidn' => $user->nidn,
                'prodi' => $user->prodi,
            ], $summary);
        })->values()->all();
    }

    private function proposalQuery(array $userIds, array $filters): Builder
    {
        $effectiveYear = $filters['acuan_year'] ?? $filters['year'] ?? null;

        return Proposal::query()
            ->whereIn('user_id', $userIds)
            ->with(['biaya', 'skemaRef:id,nama'])
            ->withCount(['progressReports', 'outputs'])
            ->when($effectiveYear !== null, fn (Builder $query) => $query->where('tahun_pelaksanaan', $effectiveYear));
    }

    private function summarize(Collection $proposals): array
    {
        $fundedProposals = $proposals->filter(fn (Proposal $proposal): bool => $proposal->status_keputusan === 'Didanai');

        $totalPendanaan = 0;
        $perSkema = [];
        $perTahun = [];

        foreach ($fundedProposals as $proposal) {
            $amount = (int) $proposal->total_dana;
            $totalPendanaan += $amount;

            $skemaName = $proposal->skemaRef?->nama ?? $proposal->skema_label;
            $skemaKey = $proposal->skema !== null ? 'id:'.$proposal->skema : 'nama:'.$skemaName;

            if (! isset($perSkema[$skemaKey])) {
                $perSkema[$skemaKey] = [
                    'skema_id' => $proposal->skema !== null ? (int) $proposal->skema : null,
                    'skema' => $skemaName,
                    'nama_skema' => $skemaName,
                    'jumlah_proposal' => 0,
                    'total_proposal' => 0,
                    'total_pendanaan' => 0,
                ];
            }

            $perSkema[$skemaKey]['jumlah_proposal']++;
            $perSkema[$skemaKey]['total_proposal']++;
            $perSkema[$skemaKey]['total_pendanaan'] += $amount;

            $tahun = (int) $proposal->tahun_pelaksanaan;
            if (! isset($perTahun[$tahun])) {
                $perTahun[$tahun] = [
                    'tahun' => $tahun,
                    'jumlah_proposal' => 0,
                    'total_proposal' => 0,
                    'total_pendanaan' => 0,
                ];
            }

            $perTahun[$tahun]['jumlah_proposal']++;
            $perTahun[$tahun]['total_proposal']++;
            $perTahun[$tahun]['total_pendanaan'] += $amount;
        }

        ksort($perTahun);

        $perSkemaRows = array_map(function (array $row): array {
            $row['total_dana'] = $row['total_pendanaan'];
            $row['total_anggaran'] = $row['total_pendanaan'];
            $row['total_pendanaan_format'] = $this->formatRupiah($row['total_pendanaan']);
            $row['total_pendanaan_formatted'] = $row['total_pendanaan_format'];

            return $row;
        }, array_values($perSkema));

        $perTahunRows = array_map(function (array $row): array {
            $row['total_dana'] = $row['total_pendanaan'];
            $row['total_anggaran'] = $row['total_pendanaan'];
            $row['total_pendanaan_format'] = $this->formatRupiah($row['total_pendanaan']);
            $row['total_pendanaan_formatted'] = $row['total_pendanaan_format'];

            return $row;
        }, array_values($perTahun));

        $totalLaporan = (int) $proposals->sum('progress_reports_count');
        $totalLuaran = (int) $proposals->sum('outputs_count');

        return [
            'proposal_diajukan' => $proposals->count(),
            'proposal_didanai' => $fundedProposals->count(),
            'laporan_terkumpul' => $totalLaporan,
            'luaran' => $totalLuaran,
            'total_pendanaan' => $totalPendanaan,
            'total_pendanaan_format' => $this->formatRupiah($totalPendanaan),
            'total_pendanaan_formatted' => $this->formatRupiah($totalPendanaan),
            'rincian_pendanaan' => [
                'total' => $totalPendanaan,
                'total_pendanaan' => $totalPendanaan,
                'total_format' => $this->formatRupiah($totalPendanaan),
                'per_skema' => $perSkemaRows,
                'per_tahun' => $perTahunRows,
                'skema' => $perSkemaRows,
                'tahun' => $perTahunRows,
            ],
            'pendanaan_per_skema' => $perSkemaRows,
            'pendanaan_per_tahun' => $perTahunRows,
            'rincian_per_skema' => $perSkemaRows,
            'rincian_per_tahun' => $perTahunRows,
        ];
    }

    public function formatRupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
