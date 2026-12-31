<?php

namespace App\Jobs;

use App\Services\GoogleScholarSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncGoogleScholarJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly ?int $userId = null,
        public readonly string $triggerType = 'scheduled',
        public readonly ?int $triggeredBy = null,
    ) {
    }

    public function handle(GoogleScholarSyncService $service): void
    {
        $service->runSync($this->userId, $this->triggeredBy, $this->triggerType);
    }
}
