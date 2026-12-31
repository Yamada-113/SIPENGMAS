<?php

namespace Tests\Feature;

use App\Jobs\SyncGoogleScholarJob;
use App\Models\PublicationSyncLog;
use App\Models\PublikasiDosen;
use App\Models\User;
use App\Services\GoogleScholar\GoogleScholarDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GoogleScholarSyncTest extends TestCase
{
    use RefreshDatabase;

    private function bindFakeDriver(array $items): void
    {
        $this->app->instance(GoogleScholarDriver::class, new class($items) implements GoogleScholarDriver
        {
            public function __construct(private readonly array $items)
            {
            }

            public function fetchPublications(string $scholarId): array
            {
                return $this->items;
            }
        });
    }

    public function test_scheduled_sync_saves_publications_prevents_duplicates_and_logs(): void
    {
        $dosen = User::create([
            'name' => 'Dosen Scholar',
            'email' => 'dosen@fti.test',
            'role' => 'Dosen',
            'fakultas' => 'FTI',
            'google_scholar_id' => 'SCHOLAR-123',
        ]);

        $this->bindFakeDriver([
            [
                'external_id' => 'pub-1',
                'title' => 'Sistem Informasi Pengabdian',
                'authors' => 'Dosen Scholar, Penulis Lain',
                'venue' => 'Jurnal Teknologi',
                'year' => 2025,
                'doi' => '10.1234/jt.2025.01',
                'url' => 'https://example.test/pub-1',
            ],
        ]);

        $this->artisan('scholar:sync')->assertSuccessful();

        $this->assertDatabaseCount('publikasi_dosen', 1);
        $this->assertDatabaseHas('publikasi_dosen', [
            'user_id' => $dosen->id,
            'external_id' => 'pub-1',
            'title' => 'Sistem Informasi Pengabdian',
            'is_verified' => false,
            'source' => 'scholar',
        ]);

        $this->assertDatabaseHas('publication_sync_logs', [
            'trigger_type' => 'scheduled',
            'status' => 'completed',
            'total_synced' => 1,
        ]);

        // Jalankan ulang: tidak boleh duplikat.
        $this->artisan('scholar:sync')->assertSuccessful();

        $this->assertDatabaseCount('publikasi_dosen', 1);
        $this->assertDatabaseCount('publication_sync_logs', 2);
        $this->assertSame(1, PublicationSyncLog::query()->latest('id')->first()->total_synced);
    }

    public function test_admin_can_trigger_manual_sync(): void
    {
        Queue::fake();

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@fti.test',
            'role' => 'Admin',
        ]);
        $dosen = User::create([
            'name' => 'Dosen',
            'email' => 'dosen@fti.test',
            'role' => 'Dosen',
            'fakultas' => 'FTI',
            'google_scholar_id' => 'SCHOLAR-999',
        ]);

        $this->actingAs($admin)
            ->postJson(route('api.admin.scholar_sync.trigger'), [
                'user_id' => $dosen->id,
            ])
            ->assertStatus(202);

        Queue::assertPushed(SyncGoogleScholarJob::class, function (SyncGoogleScholarJob $job) use ($dosen, $admin): bool {
            return $job->userId === $dosen->id
                && $job->triggerType === 'manual'
                && $job->triggeredBy === $admin->id;
        });
    }

    public function test_non_admin_cannot_trigger_manual_sync(): void
    {
        Queue::fake();

        $dosen = User::create([
            'name' => 'Dosen',
            'email' => 'dosen@fti.test',
            'role' => 'Dosen',
            'fakultas' => 'FTI',
            'google_scholar_id' => 'SCHOLAR-999',
        ]);

        $this->actingAs($dosen)
            ->postJson(route('api.admin.scholar_sync.trigger'), [
                'user_id' => $dosen->id,
            ])
            ->assertForbidden();

        Queue::assertNothingPushed();
    }
}
