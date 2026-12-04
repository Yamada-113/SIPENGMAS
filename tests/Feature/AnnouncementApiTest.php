<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_announcement_management_page_and_other_roles_are_denied(): void
    {
        $this->withoutVite();
        $admin = User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);
        $proposer = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Kelola Call for Proposal')
            ->assertSee('Lampiran Panduan (PDF)')
            ->assertSee('maksimal 5 MB');

        $this->actingAs($proposer)
            ->get(route('admin.announcements.index'))
            ->assertForbidden();
    }

    public function test_proposer_dashboard_shows_published_call_for_proposal_announcements(): void
    {
        $this->withoutVite();
        $proposer = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($proposer)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('Call for Proposal Terpusat')
            ->assertSee('call-for-proposal-list')
            ->assertSee('Unduh Panduan PDF');
    }

    public function test_admin_can_create_published_announcement_with_private_pdf_attachment(): void
    {
        Storage::fake('local');
        $admin = User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);

        $response = $this->actingAs($admin)
            ->postJson(route('api.announcements.store'), [
                'title' => 'Call for Proposal',
                'content' => 'Pendaftaran proposal telah dibuka.',
                'attachment' => UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf'),
                'is_published' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Call for Proposal')
            ->assertJsonPath('data.is_published', true)
            ->assertJsonMissingPath('data.attachment_path');

        $announcement = Announcement::firstOrFail();
        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'attachment_path' => $announcement->attachment_path,
            'is_published' => true,
        ]);
        Storage::disk('local')->assertExists($announcement->attachment_path);
        $this->assertStringContainsString(
            route('api.announcements.download', $announcement),
            $response->json('data.attachment_url')
        );
    }

    public function test_non_pdf_and_pdf_over_five_megabytes_are_rejected(): void
    {
        Storage::fake('local');
        $admin = User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);
        $payload = [
            'title' => 'Call for Proposal',
            'content' => 'Pendaftaran proposal telah dibuka.',
            'is_published' => true,
        ];

        $this->actingAs($admin)
            ->postJson(route('api.announcements.store'), $payload + [
                'attachment' => UploadedFile::fake()->create('panduan.txt', 10, 'text/plain'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachment');

        $this->postJson(route('api.announcements.store'), $payload + [
            'attachment' => UploadedFile::fake()->create('panduan.pdf', 5121, 'application/pdf'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachment');
    }

    public function test_authenticated_users_can_only_list_and_download_published_announcements(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('announcements/published.pdf', '%PDF-1.4 published');
        Storage::disk('local')->put('announcements/draft.pdf', '%PDF-1.4 draft');

        $published = Announcement::create([
            'title' => 'Call for Proposal',
            'content' => 'Pendaftaran proposal telah dibuka.',
            'attachment_path' => 'announcements/published.pdf',
            'is_published' => true,
        ]);
        $draft = Announcement::create([
            'title' => 'Draft Call',
            'content' => 'Pengumuman belum diterbitkan.',
            'attachment_path' => 'announcements/draft.pdf',
            'is_published' => false,
        ]);
        $user = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($user)
            ->getJson(route('api.announcements.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Call for Proposal');

        $this->get(route('api.announcements.download', $published))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->getJson(route('api.announcements.show', $draft))
            ->assertNotFound();
        $this->get(route('api.announcements.download', $draft))
            ->assertNotFound();
    }

    public function test_non_admin_cannot_create_or_modify_announcements(): void
    {
        $user = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($user)
            ->postJson(route('api.announcements.store'), [])
            ->assertForbidden();
    }

    public function test_admin_can_update_and_delete_an_announcement_and_its_attachment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('announcements/old.pdf', '%PDF-1.4 old');
        $announcement = Announcement::create([
            'title' => 'Call for Proposal',
            'content' => 'Pengumuman awal.',
            'attachment_path' => 'announcements/old.pdf',
            'is_published' => false,
        ]);
        $admin = User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);

        $this->actingAs($admin)
            ->patchJson(route('api.announcements.update', $announcement), [
                'title' => 'Call for Proposal Baru',
                'attachment' => UploadedFile::fake()->create('panduan-baru.pdf', 20, 'application/pdf'),
                'is_published' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Call for Proposal Baru')
            ->assertJsonPath('data.is_published', true);

        Storage::disk('local')->assertMissing('announcements/old.pdf');
        $newPath = $announcement->fresh()->attachment_path;
        Storage::disk('local')->assertExists($newPath);

        $this->deleteJson(route('api.announcements.destroy', $announcement))
            ->assertNoContent();

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
        Storage::disk('local')->assertMissing($newPath);
    }
}
