<?php

namespace App\Console\Commands;

use App\Jobs\SyncGoogleScholarJob;
use Illuminate\Console\Command;

class SyncGoogleScholar extends Command
{
    protected $signature = 'scholar:sync {--user= : ID dosen yang disinkronkan} {--trigger=scheduled : Jenis trigger (scheduled|manual)}';

    protected $description = 'Sinkronisasi publikasi Google Scholar dosen di background';

    public function handle(): int
    {
        $userId = $this->option('user');
        $trigger = (string) $this->option('trigger');

        SyncGoogleScholarJob::dispatch(
            $userId !== null ? (int) $userId : null,
            $trigger !== '' ? $trigger : 'scheduled',
            null
        );

        $this->info($userId !== null
            ? "Sinkronisasi Google Scholar untuk dosen #{$userId} dijadwalkan."
            : 'Sinkronisasi Google Scholar untuk semua dosen dijadwalkan.');

        return self::SUCCESS;
    }
}
