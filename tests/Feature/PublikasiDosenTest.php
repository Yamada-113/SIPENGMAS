<?php

namespace Tests\Feature;

use App\Models\PublikasiDosen;
use App\Models\User;
use App\Services\GoogleScholar\GoogleScholarDriver;
use App\Services\GoogleScholarSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublikasiDosenTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_only_sees_own_publications_and_other_users_get_403(): void
    {
        $owner = User::create([
            'name' => 'Dosen Pemilik',
            'email' => 'owner@fti.test',
            'role' => 'Dosen',
            'fakultas' => 'FTI',
        ]);
        $other = User::create([
            'name' => 'Dosen Lain',
            'email' => 'other@fti.test',
            'role' => 'Dosen',
            'fakultas' => 'FTI',
        ]);

        $publication = PublikasiDosen::create([
            'user_id' => $owner->id,
            'external_id' => 'pub-1',
            'hash' => GoogleScholarSyncService::hashPublication('Judul Artikel', 2025),
            'title' => 'Judul Artikel',
            'authors' => 'Dosen Pemilik',
            'venue' => 'Jurnal A',
            'year' => 2025,
            'source' => 'scholar',
            'is_verified' => false,
        ]);

        $this->actingAs($owner)
            ->getJson(route('api.publikasi_dosen.index'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.title', 'Judul Artikel');

        $this->actingAs($owner)
            ->getJson(route('api.publikasi_dosen.show', $publication))
            ->assertOk();

        $this->actingAs($other)
            ->getJson(route('api.publikasi_dosen.show', $publication))
            ->assertForbidden();

        $this->actingAs($other)
            ->getJson(route('api.publikasi_dosen.index') . '?user_id=' . $owner->id)
            ->assertForbidden();
    }

    public function test_dosen_can_correct_publication_as_verified_and_sync_does_not_overwrite_it(): void
    {
        $dosen = User::create([
            'name' => 'Dosen Pemilik',
            'email' => 'owner@fti.test',
            'role' => 'Dosen',
            'fakultas' => 'FTI',
            'google_scholar_id' => 'SCHOLAR-1',
        ]);

        $driverItems = [[
            'external_id' => 'pub-1',
            'title' => 'Judul Awal dari Scholar',
            'authors' => 'Penulis Lama',
            'venue' => 'Jurnal Lama',
            'year' => 2024,
            'doi' => '10.1234/lama',
            'url' => 'https://example.test/lama',
        ]];

        $this->app->instance(GoogleScholarDriver::class, new class($driverItems) implements GoogleScholarDriver
        {
            public function __construct(private readonly array $items)
            {
            }

            public function fetchPublications(string $scholarId): array
            {
                return $this->items;
            }
        });

        $service = app(GoogleScholarSyncService::class);
        $service->syncUser($dosen);
        $publication = PublikasiDosen::firstOrFail();

        $this->actingAs($dosen)
            ->patchJson(route('api.publikasi_dosen.update', $publication), [
                'title' => 'Judul Hasil Koreksi Manual',
                'authors' => 'Penulis Koreksi',
                'venue' => 'Jurnal Koreksi',
                'year' => 2024,
                'doi' => '10.1234/koreksi',
                'url' => 'https://example.test/koreksi',
            ])
            ->assertOk()
            ->assertJsonPath('data.is_verified', true)
            ->assertJsonPath('data.title', 'Judul Hasil Koreksi Manual');

        $publication->refresh();
        $this->assertTrue($publication->is_verified);
        $this->assertNotNull($publication->verified_at);
        $this->assertSame('manual', $publication->source);

        // Sinkronisasi ulang dengan data Scholar asli tidak boleh menimpa koreksi.
        $service->syncUser($dosen);

        $publication->refresh();
        $this->assertSame('Judul Hasil Koreksi Manual', $publication->title);
        $this->assertSame('Penulis Koreksi', $publication->authors);
        $this->assertSame('Jurnal Koreksi', $publication->venue);
        $this->assertSame('10.1234/koreksi', $publication->doi);
        $this->assertTrue($publication->is_verified);
        $this->assertDatabaseCount('publikasi_dosen', 1);
    }
}
