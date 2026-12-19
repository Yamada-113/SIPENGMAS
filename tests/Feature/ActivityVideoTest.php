<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_a_google_drive_video_link(): void
    {
        [$owner, $proposal] = $this->createProposal();
        $videoUrl = 'https://drive.google.com/file/d/abc123/view?usp=sharing';

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => $videoUrl,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('proposal', [
            'id' => $proposal->id,
            'video_url' => $videoUrl,
        ]);

        $this->assertSame($videoUrl, $proposal->fresh()->video_url);
    }

    public function test_owner_can_replace_or_clear_the_video_link(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => 'https://drive.google.com/file/d/abc123/view',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => '',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($proposal->fresh()->video_url);
    }

    public function test_video_link_from_another_domain_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => 'https://docs.google.com/document/d/abc123',
            ])
            ->assertSessionHasErrors([
                'video_url' => 'Tautan video harus menggunakan domain drive.google.com.',
            ]);

        $this->assertNull($proposal->fresh()->video_url);
    }

    public function test_lookalike_drive_domain_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => 'https://drive.google.com.evil.com/file/d/abc123/view',
            ])
            ->assertSessionHasErrors([
                'video_url' => 'Tautan video harus menggunakan domain drive.google.com.',
            ]);

        $this->assertNull($proposal->fresh()->video_url);
    }

    public function test_non_https_video_link_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => 'http://drive.google.com/file/d/abc123/view',
            ])
            ->assertSessionHasErrors([
                'video_url' => 'Tautan video harus berupa URL https yang valid.',
            ]);

        $this->assertNull($proposal->fresh()->video_url);
    }

    public function test_invalid_video_url_is_rejected(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => 'bukan-url',
            ])
            ->assertSessionHasErrors('video_url');

        $this->assertNull($proposal->fresh()->video_url);
    }

    public function test_video_link_update_returns_json_for_api_callers(): void
    {
        [$owner, $proposal] = $this->createProposal();
        $videoUrl = 'https://drive.google.com/open?id=abc123';

        $this->actingAs($owner)
            ->putJson(route('dosen.proposal.video.update', $proposal), [
                'video_url' => $videoUrl,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('video_url', $videoUrl);
    }

    public function test_saved_video_link_is_returned_in_proposal_detail(): void
    {
        [$owner, $proposal] = $this->createProposal();
        $videoUrl = 'https://drive.google.com/file/d/abc123/view';
        $proposal->update(['video_url' => $videoUrl]);

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('proposal.video_url', $videoUrl);
    }

    public function test_non_owner_cannot_update_the_video_link(): void
    {
        [, $proposal] = $this->createProposal();
        $otherUser = $this->createUser('Dosen Pengusul');

        $this->actingAs($otherUser)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => 'https://drive.google.com/file/d/abc123/view',
            ])
            ->assertForbidden();

        $this->assertNull($proposal->fresh()->video_url);
    }

    public function test_guest_cannot_update_the_video_link(): void
    {
        [, $proposal] = $this->createProposal();

        $this->put(route('dosen.proposal.video.update', $proposal), [
            'video_url' => 'https://drive.google.com/file/d/abc123/view',
        ])->assertRedirect(route('login'));

        $this->assertNull($proposal->fresh()->video_url);
    }

    public function test_video_link_cannot_be_saved_for_a_non_pengabdian_proposal(): void
    {
        [$owner, $proposal] = $this->createProposal(['kategori' => 'Penelitian']);

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => 'https://drive.google.com/file/d/abc123/view',
            ])
            ->assertSessionHasErrors([
                'video_url' => 'Tautan video hanya dapat disimpan untuk proposal Pengabdian.',
            ]);

        $this->assertNull($proposal->fresh()->video_url);
    }

    public function test_video_link_cannot_be_saved_for_a_proposal_that_is_not_funded(): void
    {
        [$owner, $proposal] = $this->createProposal(['status_keputusan' => null]);

        $this->actingAs($owner)
            ->put(route('dosen.proposal.video.update', $proposal), [
                'video_url' => 'https://drive.google.com/file/d/abc123/view',
            ])
            ->assertSessionHasErrors([
                'video_url' => 'Tautan video hanya dapat disimpan untuk proposal yang sudah Didanai.',
            ]);

        $this->assertNull($proposal->fresh()->video_url);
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
