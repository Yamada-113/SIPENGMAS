<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_multiple_media_links(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => [
                    'https://www.kompas.com/berita-kegiatan',
                    'https://news.detik.com/berita-kegiatan',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('media_links', 2);
        $this->assertDatabaseHas('media_links', [
            'proposal_id' => $proposal->id,
            'url' => 'https://www.kompas.com/berita-kegiatan',
        ]);
        $this->assertTrue($proposal->hasMediaLinks());
    }

    public function test_saving_media_links_replaces_the_previous_set(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => [
                    'https://www.kompas.com/berita-lama',
                    'https://news.detik.com/berita-lama',
                ],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => ['https://www.antaranews.com/berita-baru'],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('media_links', 1);
        $this->assertDatabaseHas('media_links', [
            'proposal_id' => $proposal->id,
            'url' => 'https://www.antaranews.com/berita-baru',
        ]);
        $this->assertDatabaseMissing('media_links', [
            'url' => 'https://www.kompas.com/berita-lama',
        ]);
    }

    public function test_empty_media_links_are_rejected_and_existing_links_remain(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => ['https://www.kompas.com/berita-kegiatan'],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => [],
            ])
            ->assertSessionHasErrors([
                'links' => 'Minimal satu tautan publikasi media massa wajib diisi.',
            ]);

        $this->assertDatabaseCount('media_links', 1);
    }

    public function test_non_https_media_link_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => ['http://www.kompas.com/berita-kegiatan'],
            ])
            ->assertSessionHasErrors([
                'links.0' => 'Tautan publikasi media massa harus berupa URL https yang valid.',
            ]);

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_invalid_media_link_url_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => ['bukan-url'],
            ])
            ->assertSessionHasErrors('links.0');

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_duplicate_media_links_are_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => [
                    'https://www.kompas.com/berita-kegiatan',
                    'https://www.kompas.com/berita-kegiatan',
                ],
            ])
            ->assertSessionHasErrors('links.1');

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_owner_can_save_up_to_five_media_links(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $links = [
            'https://www.kompas.com/berita-1',
            'https://news.detik.com/berita-2',
            'https://www.antaranews.com/berita-3',
            'https://www.tempo.co/berita-4',
            'https://www.republika.co.id/berita-5',
        ];

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => $links,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('media_links', 5);
        $this->assertSame($links, $proposal->mediaLinks()->pluck('url')->all());
    }

    public function test_duplicate_media_links_with_whitespace_or_uppercase_host_are_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => [
                    'https://www.kompas.com/berita-kegiatan',
                    '  HTTPS://WWW.KOMPAS.COM/berita-kegiatan  ',
                ],
            ])
            ->assertSessionHasErrors('links.1');

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_more_than_five_media_links_are_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $links = [];
        for ($i = 1; $i <= 6; $i++) {
            $links[] = "https://www.kompas.com/berita-{$i}";
        }

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => $links,
            ])
            ->assertSessionHasErrors([
                'links' => 'Maksimal 5 tautan publikasi media massa dapat disimpan.',
            ]);

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_media_link_update_returns_json_for_api_callers(): void
    {
        [$owner, $proposal] = $this->createProposal();
        $url = 'https://www.kompas.com/berita-kegiatan';

        $this->actingAs($owner)
            ->putJson(route('dosen.proposal.media_links.update', $proposal), [
                'links' => [$url],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('links.0.url', $url);
    }

    public function test_non_owner_cannot_save_media_links(): void
    {
        [, $proposal] = $this->createProposal();
        $otherUser = $this->createUser('Dosen Pengusul');

        $this->actingAs($otherUser)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => ['https://www.kompas.com/berita-kegiatan'],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_guest_cannot_save_media_links(): void
    {
        [, $proposal] = $this->createProposal();

        $this->put(route('dosen.proposal.media_links.update', $proposal), [
            'links' => ['https://www.kompas.com/berita-kegiatan'],
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_media_links_cannot_be_saved_for_a_non_pengabdian_proposal(): void
    {
        [$owner, $proposal] = $this->createProposal(['kategori' => 'Penelitian']);

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => ['https://www.kompas.com/berita-kegiatan'],
            ])
            ->assertSessionHasErrors([
                'links' => 'Tautan publikasi media massa hanya dapat disimpan untuk proposal Pengabdian.',
            ]);

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_media_links_cannot_be_saved_for_a_proposal_that_is_not_funded(): void
    {
        [$owner, $proposal] = $this->createProposal(['status_keputusan' => null]);

        $this->actingAs($owner)
            ->put(route('dosen.proposal.media_links.update', $proposal), [
                'links' => ['https://www.kompas.com/berita-kegiatan'],
            ])
            ->assertSessionHasErrors([
                'links' => 'Tautan publikasi media massa hanya dapat disimpan untuk proposal yang sudah Didanai.',
            ]);

        $this->assertDatabaseCount('media_links', 0);
    }

    public function test_proposal_without_media_links_has_no_media_links(): void
    {
        [, $proposal] = $this->createProposal();

        $this->assertFalse($proposal->hasMediaLinks());
    }

    private function createProposal(array $attributes = []): array
    {
        $owner = $this->createUser('Dosen Pengusul');

        $proposal = Proposal::create(array_merge([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Pengabdian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ], $attributes));

        return [$owner, $proposal];
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'role' => $role,
        ]);
    }
}
