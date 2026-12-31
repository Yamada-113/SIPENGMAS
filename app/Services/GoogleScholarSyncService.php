<?php

namespace App\Services;

use App\Models\PublicationSyncLog;
use App\Models\PublikasiDosen;
use App\Models\User;
use App\Services\GoogleScholar\GoogleScholarDriver;
use Illuminate\Support\Carbon;
use Throwable;

class GoogleScholarSyncService
{
    public function __construct(private readonly GoogleScholarDriver $driver)
    {
    }

    public function runSync(?int $userId = null, ?int $triggeredBy = null, string $triggerType = 'scheduled'): PublicationSyncLog
    {
        $log = PublicationSyncLog::create([
            'triggered_by' => $triggeredBy,
            'trigger_type' => $triggerType,
            'status' => 'processing',
            'started_at' => now(),
        ]);

        try {
            $total = 0;

            if ($userId !== null) {
                $user = User::query()->find($userId);
                if ($user && filled($user->google_scholar_id)) {
                    $total += $this->syncUser($user);
                }
            } else {
                $users = User::query()
                    ->whereNotNull('google_scholar_id')
                    ->where('google_scholar_id', '!=', '')
                    ->whereIn('role', ['Dosen', 'Dosen Pengusul'])
                    ->orderBy('id')
                    ->get();

                foreach ($users as $user) {
                    $total += $this->syncUser($user);
                }
            }

            $log->update([
                'status' => 'completed',
                'total_synced' => $total,
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
        }

        return $log;
    }

    /**
     * Sinkronisasi satu dosen. Record verified tidak pernah ditimpa (H-14).
     */
    public function syncUser(User $user): int
    {
        $scholarId = trim((string) $user->google_scholar_id);
        if ($scholarId === '') {
            return 0;
        }

        $items = $this->driver->fetchPublications($scholarId);
        $synced = 0;

        foreach ($items as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $year = isset($item['year']) && $item['year'] !== '' ? (int) $item['year'] : null;
            $externalId = isset($item['external_id']) && $item['external_id'] !== ''
                ? (string) $item['external_id']
                : null;
            $hash = self::hashPublication($title, $year);

            $existing = PublikasiDosen::query()
                ->where('user_id', $user->id)
                ->where(function ($query) use ($hash, $externalId): void {
                    $query->where('hash', $hash);
                    if ($externalId !== null) {
                        $query->orWhere('external_id', $externalId);
                    }
                })
                ->first();

            if ($existing && $existing->is_verified) {
                continue;
            }

            $payload = [
                'title' => $title,
                'authors' => $item['authors'] ?? null,
                'venue' => $item['venue'] ?? null,
                'year' => $year,
                'doi' => $item['doi'] ?? null,
                'url' => $item['url'] ?? null,
                'source' => 'scholar',
                'synced_at' => Carbon::now(),
            ];

            if ($existing) {
                if ($externalId !== null) {
                    $payload['external_id'] = $externalId;
                }
                $existing->update($payload);
            } else {
                PublikasiDosen::create(array_merge($payload, [
                    'user_id' => $user->id,
                    'external_id' => $externalId,
                    'hash' => $hash,
                    'is_verified' => false,
                ]));
            }

            $synced++;
        }

        return $synced;
    }

    public static function hashPublication(string $title, ?int $year): string
    {
        $normalizedTitle = mb_strtolower(preg_replace('/\s+/', ' ', trim($title)));
        return hash('sha256', $normalizedTitle . '|' . ($year ?? ''));
    }
}
