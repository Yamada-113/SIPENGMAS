<?php

namespace App\Services;

use App\Models\Deadline;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EmailBlastService
{
    /**
     * Dosen FTI aktif yang memiliki alamat email.
     */
    public function recipients(): Collection
    {
        return User::query()
            ->whereIn('role', ['Dosen', 'Dosen Pengusul'])
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->where(function (Builder $query): void {
                $query->where('fakultas', 'FTI')
                    ->orWhere('fakultas', 'like', '%Teknologi Industri%')
                    ->orWhere('fakultas', 'like', '%FTI%');
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Ganti placeholder tanggal dinamis dari tabel deadlines.
     */
    public function renderPlaceholders(string $text): string
    {
        $deadlines = Deadline::query()->get()->keyBy('type');

        $values = [
            'tenggat_proposal' => $deadlines->get(Deadline::TYPE_PROPOSAL)?->deadline_date,
            'tenggat_laporan_kemajuan' => $deadlines->get(Deadline::TYPE_PROGRESS_REPORT)?->deadline_date,
            'tenggat_kemajuan' => $deadlines->get(Deadline::TYPE_PROGRESS_REPORT)?->deadline_date,
            'tenggat_laporan_akhir' => $deadlines->get(Deadline::TYPE_FINAL_REPORT)?->deadline_date,
            'tenggat_akhir' => $deadlines->get(Deadline::TYPE_FINAL_REPORT)?->deadline_date,
        ];

        foreach ($values as $key => $date) {
            $formatted = $date
                ? Carbon::parse($date)->locale('id')->translatedFormat('d F Y')
                : 'Belum ditetapkan';

            $text = str_replace(
                ['{{' . $key . '}}', '{{ ' . $key . ' }}'],
                $formatted,
                $text
            );
        }

        return $text;
    }
}
