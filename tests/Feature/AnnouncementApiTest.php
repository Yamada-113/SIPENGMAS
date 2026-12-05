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
            ->assertSee('name="kategori"', false)
            ->assertSee('value="Penelitian"', false)
            ->assertSee('name="tanggal_buka"', false)
            ->assertSee('name="tanggal_tutup"', false)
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
            ->assertSee('Call Pengabdian')
            ->assertSee('Call Penelitian')
            ->assertSee('call-for-proposal-penelitian-list')
            ->assertSee('Lihat semua Call Penelitian')
            ->assertSee(route('dosen.call_penelitian'))
            ->assertSee('kategori=Penelitian')
            ->assertSee('call-for-proposal-pengabdian-list')
            ->assertSee('Lihat semua Call Pengabdian')
            ->assertSee(route('dosen.call_pengabdian'))
            ->assertSee('kategori=Pengabdian')
            ->assertSee('aktif=1')
            ->assertSee('Batas waktu pendaftaran:')
            ->assertSee('Ajukan Proposal')
            ->assertSee(route('dosen.pengajuan.skema'))
            ->assertSee('flex-column flex-md-row', false)
            ->assertSee('flex-column flex-sm-row', false)
            ->assertSee('Unduh Panduan PDF');
    }

    public function test_proposer_can_open_a_research_calls_page_filtered_to_research_category(): void
    {
        $this->withoutVite();
        $proposer = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($proposer)
            ->get(route('dosen.call_penelitian'))
            ->assertOk()
            ->assertSee('Daftar Call Penelitian')
            ->assertDontSee('Kembali ke Dasbor')
            ->assertSee('kategori=Penelitian')
            ->assertDontSee('kategori=Pengabdian')
            ->assertDontSee('Call Pengabdian');
    }

    public function test_proposer_can_open_a_community_service_calls_page_filtered_to_community_service_category(): void
    {
        $this->withoutVite();
        $proposer = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($proposer)
            ->get(route('dosen.call_pengabdian'))
            ->assertOk()
            ->assertSee('Daftar Call Pengabdian')
            ->assertDontSee('Kembali ke Dasbor')
            ->assertSee('kategori=Pengabdian')
            ->assertDontSee('kategori=Penelitian')
            ->assertDontSee('Call Penelitian');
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
                'kategori' => 'Penelitian',
                'tanggal_buka' => '2026-12-01',
                'tanggal_tutup' => '2026-12-31',
                'attachment' => UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf'),
                'is_published' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Call for Proposal')
            ->assertJsonPath('data.kategori', 'Penelitian')
            ->assertJsonPath('data.tanggal_buka', '2026-12-01')
            ->assertJsonPath('data.tanggal_tutup', '2026-12-31')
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
            'kategori' => 'Pengabdian',
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-31',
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

    public function test_call_cannot_close_before_its_open_date(): void
    {
        Storage::fake('local');
        $admin = User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);

        $this->actingAs($admin)
            ->postJson(route('api.announcements.store'), [
                'title' => 'Call dengan Periode Tidak Valid',
                'content' => 'Tanggal penutupan lebih awal daripada tanggal pembukaan.',
                'kategori' => 'Pengabdian',
                'tanggal_buka' => '2026-12-10',
                'tanggal_tutup' => '2026-12-09',
                'attachment' => UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf'),
                'is_published' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_tutup');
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

    public function test_research_category_filter_returns_only_research_announcements(): void
    {
        $research = Announcement::create([
            'title' => 'Call Penelitian',
            'content' => 'Pendaftaran penelitian dibuka.',
            'kategori' => 'Penelitian',
            'attachment_path' => 'announcements/penelitian.pdf',
            'is_published' => true,
        ]);
        Announcement::create([
            'title' => 'Call Pengabdian',
            'content' => 'Pendaftaran pengabdian dibuka.',
            'kategori' => 'Pengabdian',
            'attachment_path' => 'announcements/pengabdian.pdf',
            'is_published' => true,
        ]);
        $user = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($user)
            ->getJson(route('api.announcements.index', ['kategori' => 'Penelitian']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $research->id)
            ->assertJsonPath('data.0.kategori', 'Penelitian')
            ->assertJsonPath('data.0.title', 'Call Penelitian');
    }

    public function test_community_service_category_filter_excludes_research_announcements(): void
    {
        $communityService = Announcement::create([
            'title' => 'Call Pengabdian',
            'content' => 'Pendaftaran pengabdian dibuka.',
            'kategori' => 'Pengabdian',
            'attachment_path' => 'announcements/pengabdian.pdf',
            'is_published' => true,
        ]);
        Announcement::create([
            'title' => 'Call Penelitian',
            'content' => 'Pendaftaran penelitian dibuka.',
            'kategori' => 'Penelitian',
            'attachment_path' => 'announcements/penelitian.pdf',
            'is_published' => true,
        ]);
        $user = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($user)
            ->getJson(route('api.announcements.index', ['kategori' => 'Pengabdian']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $communityService->id)
            ->assertJsonPath('data.0.kategori', 'Pengabdian')
            ->assertJsonPath('data.0.title', 'Call Pengabdian');
    }

    public function test_active_call_filter_includes_today_and_excludes_expired_future_and_draft_calls(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $today = today()->toDateString();
        $yesterday = today()->subDay()->toDateString();
        $tomorrow = today()->addDay()->toDateString();

        $active = Announcement::create([
            'title' => 'Call Pengabdian Aktif',
            'content' => 'Pendaftaran dibuka hari ini.',
            'kategori' => 'Pengabdian',
            'tanggal_buka' => $today,
            'tanggal_tutup' => $today,
            'attachment_path' => 'announcements/aktif.pdf',
            'is_published' => true,
        ]);
        Announcement::create([
            'title' => 'Call Kedaluwarsa',
            'content' => 'Pendaftaran sudah ditutup.',
            'kategori' => 'Pengabdian',
            'tanggal_buka' => $yesterday,
            'tanggal_tutup' => $yesterday,
            'attachment_path' => 'announcements/kedaluwarsa.pdf',
            'is_published' => true,
        ]);
        Announcement::create([
            'title' => 'Call Mendatang',
            'content' => 'Pendaftaran belum dibuka.',
            'kategori' => 'Pengabdian',
            'tanggal_buka' => $tomorrow,
            'tanggal_tutup' => $tomorrow,
            'attachment_path' => 'announcements/mendatang.pdf',
            'is_published' => true,
        ]);
        Announcement::create([
            'title' => 'Call Draft',
            'content' => 'Belum diterbitkan.',
            'kategori' => 'Pengabdian',
            'tanggal_buka' => $today,
            'tanggal_tutup' => $today,
            'attachment_path' => 'announcements/draft.pdf',
            'is_published' => false,
        ]);
        $user = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($user)
            ->getJson(route('api.announcements.index', [
                'kategori' => 'Pengabdian',
                'aktif' => 1,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.tanggal_tutup', $today);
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
                'kategori' => 'Penelitian',
                'attachment' => UploadedFile::fake()->create('panduan-baru.pdf', 20, 'application/pdf'),
                'is_published' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Call for Proposal Baru')
            ->assertJsonPath('data.kategori', 'Penelitian')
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
