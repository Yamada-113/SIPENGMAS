<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Deadline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProposalDeadlineTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_set_and_update_proposal_deadline_per_call(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin');
        $firstCall = $this->createCall('Call Penelitian 2026', 'Penelitian', '2026-06-01', '2026-08-31');
        $secondCall = $this->createCall('Call Pengabdian 2026', 'Pengabdian', '2026-06-01', '2026-08-31');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.proposal.update', $firstCall), ['deadline_date' => '2026-07-10'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', Deadline::TYPE_PROPOSAL)
            ->assertJsonPath('data.tanggal_tenggat', '2026-07-10');

        $this->assertDatabaseHas('deadlines', [
            'type' => Deadline::TYPE_PROPOSAL,
            'announcement_id' => $firstCall->id,
            'deadline_date' => '2026-07-10 00:00:00',
            'set_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.proposal.update', $firstCall), ['deadline_date' => '2026-07-20'])
            ->assertOk();

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.proposal.update', $secondCall), ['deadline_date' => '2026-07-15'])
            ->assertOk();

        $this->assertDatabaseCount('deadlines', 2);
        $this->assertDatabaseHas('deadlines', [
            'type' => Deadline::TYPE_PROPOSAL,
            'announcement_id' => $firstCall->id,
            'deadline_date' => '2026-07-20 00:00:00',
        ]);
        $this->assertDatabaseHas('deadlines', [
            'type' => Deadline::TYPE_PROPOSAL,
            'announcement_id' => $secondCall->id,
            'deadline_date' => '2026-07-15 00:00:00',
        ]);
    }

    public function test_empty_past_or_before_call_open_date_is_rejected(): void
    {
        Carbon::setTestNow('2026-06-05 08:00:00');
        $admin = $this->createUser('Admin');
        $call = $this->createCall('Call Penelitian 2026', 'Penelitian', '2026-06-10', '2026-08-31');

        foreach ([null, '', '2026-06-04', '2026-06-09'] as $invalidDate) {
            $this->actingAs($admin)
                ->putJson(route('admin.deadlines.proposal.update', $call), ['deadline_date' => $invalidDate])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('deadline_date');
        }

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_today_and_call_open_date_are_accepted(): void
    {
        Carbon::setTestNow('2026-06-05 08:00:00');
        $admin = $this->createUser('Admin');
        $openedCall = $this->createCall('Call Sudah Buka', 'Penelitian', '2026-06-01', '2026-08-31');
        $futureCall = $this->createCall('Call Belum Buka', 'Pengabdian', '2026-06-10', '2026-08-31');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.proposal.update', $openedCall), ['deadline_date' => '2026-06-05'])
            ->assertOk();

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.proposal.update', $futureCall), ['deadline_date' => '2026-06-10'])
            ->assertOk();

        $this->assertDatabaseHas('deadlines', [
            'announcement_id' => $openedCall->id,
            'deadline_date' => '2026-06-05 00:00:00',
        ]);
        $this->assertDatabaseHas('deadlines', [
            'announcement_id' => $futureCall->id,
            'deadline_date' => '2026-06-10 00:00:00',
        ]);
    }

    public function test_non_admin_and_guest_cannot_set_proposal_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $call = $this->createCall('Call Penelitian 2026', 'Penelitian', '2026-06-01', '2026-08-31');

        foreach (['Dosen Pengusul', 'Dosen', 'Wakil Dekan 3', 'Dekan', 'Kepala Pusat 1', 'Wakil Rektor 3'] as $role) {
            $this->actingAs($this->createUser($role))
                ->putJson(route('admin.deadlines.proposal.update', $call), ['deadline_date' => '2026-07-10'])
                ->assertForbidden();
        }

        $this->putJson(route('admin.deadlines.proposal.update', $call), ['deadline_date' => '2026-07-10'])
            ->assertForbidden();

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_saved_deadline_is_shown_on_call_management_and_call_pages(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $this->withoutVite();
        $admin = $this->createUser('Admin');
        $call = $this->createCall('Call Penelitian 2026', 'Penelitian', '2026-06-01', '2026-08-31');
        Deadline::create([
            'type' => Deadline::TYPE_PROPOSAL,
            'announcement_id' => $call->id,
            'deadline_date' => '2026-07-10',
            'set_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Tenggat Pengajuan')
            ->assertSee('name="tenggat_pengajuan"', false)
            ->assertDontSee('proposal-deadline-modal');

        $this->actingAs($this->createUser('Dosen Pengusul'))
            ->getJson(route('api.announcements.index', ['kategori' => 'Penelitian', 'aktif' => 1]))
            ->assertOk()
            ->assertJsonPath('data.0.tenggat_pengajuan', '2026-07-10');

        $this->actingAs($this->createUser('Dosen Pengusul'))
            ->get(route('dosen.call_penelitian'))
            ->assertOk()
            ->assertSee('Tenggat pengajuan proposal');
    }

    public function test_proposal_deadline_type_does_not_replace_report_deadlines(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin');
        $call = $this->createCall('Call Penelitian 2026', 'Penelitian', '2026-06-01', '2026-08-31');

        $this->actingAs($admin)
            ->put(route('admin.deadlines.update'), [
                'progress_deadline' => '2026-07-10',
                'final_deadline' => '2026-08-10',
            ])
            ->assertRedirect(route('admin.deadlines.index'));

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.proposal.update', $call), ['deadline_date' => '2026-07-01'])
            ->assertOk();

        $this->assertDatabaseCount('deadlines', 3);
        $this->assertNotNull(Deadline::progressReport());
        $this->assertNotNull(Deadline::finalReport());
        $this->assertSame('2026-07-01', $call->fresh()->proposalDeadline?->deadline_date?->toDateString());
    }

    public function test_admin_can_save_proposal_deadline_as_announcement_field(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin');

        $response = $this->actingAs($admin)
            ->postJson(route('api.announcements.store'), [
                'title' => 'Call Penelitian 2026',
                'content' => 'Pendaftaran proposal dibuka.',
                'kategori' => 'Penelitian',
                'tanggal_buka' => '2026-06-01',
                'tanggal_tutup' => '2026-08-31',
                'tenggat_pengajuan' => '2026-07-10',
                'attachment' => UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf'),
                'is_published' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.tenggat_pengajuan', '2026-07-10');

        $announcement = Announcement::firstOrFail();
        $this->assertDatabaseHas('deadlines', [
            'type' => Deadline::TYPE_PROPOSAL,
            'announcement_id' => $announcement->id,
            'deadline_date' => '2026-07-10 00:00:00',
            'set_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('api.announcements.update', $announcement), [
                'tenggat_pengajuan' => '2026-07-20',
            ])
            ->assertOk()
            ->assertJsonPath('data.tenggat_pengajuan', '2026-07-20');

        $this->assertDatabaseCount('deadlines', 1);
        $this->assertDatabaseHas('deadlines', [
            'announcement_id' => $announcement->id,
            'deadline_date' => '2026-07-20 00:00:00',
        ]);

        $this->actingAs($admin)
            ->patchJson(route('api.announcements.update', $announcement), [
                'title' => 'Call Penelitian 2026 (Revisi)',
            ])
            ->assertOk()
            ->assertJsonPath('data.tenggat_pengajuan', '2026-07-20');

        $this->actingAs($admin)
            ->patchJson(route('api.announcements.update', $announcement), [
                'tenggat_pengajuan' => '',
            ])
            ->assertOk()
            ->assertJsonPath('data.tenggat_pengajuan', null);

        $this->assertDatabaseMissing('deadlines', [
            'announcement_id' => $announcement->id,
            'type' => Deadline::TYPE_PROPOSAL,
        ]);
    }

    public function test_proposal_deadline_field_rejects_past_invalid_and_before_call_open_dates(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-06-05 08:00:00');
        $admin = $this->createUser('Admin');

        foreach (['2026-06-04', '2026-06-09', '10-07-2026', 'bukan-tanggal'] as $index => $invalidDate) {
            $this->actingAs($admin)
                ->postJson(route('api.announcements.store'), [
                    'title' => 'Call Tidak Valid '.$index,
                    'content' => 'Pendaftaran proposal dibuka.',
                    'kategori' => 'Penelitian',
                    'tanggal_buka' => '2026-06-10',
                    'tanggal_tutup' => '2026-08-31',
                    'tenggat_pengajuan' => $invalidDate,
                    'attachment' => UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf'),
                    'is_published' => true,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('tenggat_pengajuan');
        }

        $existing = $this->createCall('Call Penelitian 2026', 'Penelitian', '2026-06-10', '2026-08-31');

        $this->actingAs($admin)
            ->patchJson(route('api.announcements.update', $existing), [
                'tenggat_pengajuan' => '2026-06-04',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tenggat_pengajuan');

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_proposal_deadline_field_accepts_today_and_call_open_date(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-06-05 08:00:00');
        $admin = $this->createUser('Admin');

        foreach ([
            ['Call Sudah Buka', '2026-06-01', '2026-06-05'],
            ['Call Belum Buka', '2026-06-10', '2026-06-10'],
        ] as [$title, $tanggalBuka, $deadline]) {
            $this->actingAs($admin)
                ->postJson(route('api.announcements.store'), [
                    'title' => $title,
                    'content' => 'Pendaftaran proposal dibuka.',
                    'kategori' => 'Penelitian',
                    'tanggal_buka' => $tanggalBuka,
                    'tanggal_tutup' => '2026-08-31',
                    'tenggat_pengajuan' => $deadline,
                    'attachment' => UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf'),
                    'is_published' => true,
                ])
                ->assertCreated()
                ->assertJsonPath('data.tenggat_pengajuan', $deadline);
        }

        $this->assertDatabaseCount('deadlines', 2);
    }

    private function createCall(
        string $title,
        string $kategori,
        string $tanggalBuka,
        string $tanggalTutup
    ): Announcement {
        return Announcement::create([
            'title' => $title,
            'content' => 'Pengumuman call for proposal.',
            'kategori' => $kategori,
            'tanggal_buka' => $tanggalBuka,
            'tanggal_tutup' => $tanggalTutup,
            'attachment_path' => 'announcements/call.pdf',
            'is_published' => true,
        ]);
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'role' => $role,
        ]);
    }
}
