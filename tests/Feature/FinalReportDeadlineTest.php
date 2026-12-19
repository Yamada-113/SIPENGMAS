<?php

namespace Tests\Feature;

use App\Models\Deadline;
use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinalReportDeadlineTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_set_final_report_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->setProgressDeadline('2026-08-31', $admin);

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [
                'deadline_date' => '2026-09-30',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'laporan_akhir')
            ->assertJsonPath('data.tanggal_tenggat', '2026-09-30');

        $deadline = Deadline::finalReport();

        $this->assertNotNull($deadline);
        $this->assertSame('2026-09-30', $deadline->deadline_date->toDateString());
        $this->assertSame($admin->id, $deadline->set_by);
    }

    public function test_final_report_deadline_must_not_be_empty(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->setProgressDeadline('2026-08-31', $admin);

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deadline_date');

        $this->assertNull(Deadline::finalReport());
    }

    public function test_final_report_deadline_must_not_be_earlier_than_progress_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->setProgressDeadline('2026-08-31', $admin);

        $response = $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [
                'deadline_date' => '2026-08-30',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deadline_date');

        $this->assertStringContainsString(
            'lebih awal',
            $response->json('errors.deadline_date.0')
        );
        $this->assertNull(Deadline::finalReport());
    }

    public function test_final_report_deadline_may_equal_the_progress_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->setProgressDeadline('2026-08-31', $admin);

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [
                'deadline_date' => '2026-08-31',
            ])
            ->assertOk()
            ->assertJsonPath('data.tanggal_tenggat', '2026-08-31');
    }

    public function test_final_report_deadline_must_not_be_before_today(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->setProgressDeadline('2026-06-15', $admin);

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [
                'deadline_date' => '2026-06-14',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deadline_date');

        $this->assertNull(Deadline::finalReport());
    }

    public function test_progress_report_deadline_must_be_set_first(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $response = $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [
                'deadline_date' => '2026-09-30',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deadline_date');

        $this->assertStringContainsString(
            'tenggat laporan kemajuan terlebih dahulu',
            $response->json('errors.deadline_date.0')
        );
        $this->assertNull(Deadline::finalReport());
    }

    public function test_non_admin_cannot_set_final_report_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $this->setProgressDeadline('2026-08-31');

        $users = [
            $this->createUser('Dosen Pengusul', 'Pengusul'),
            $this->createUser('Dosen Penanggung Jawab', 'PJ Kegiatan'),
            $this->createUser('Dekan', 'Dekan Fakultas'),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)
                ->putJson(route('admin.deadlines.final_report.update'), [
                    'deadline_date' => '2026-09-30',
                ])
                ->assertForbidden();
        }

        $this->assertNull(Deadline::finalReport());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->put(route('admin.deadlines.final_report.update'), [
            'deadline_date' => '2026-09-30',
        ])->assertRedirect(route('login'));
    }

    public function test_setting_final_report_deadline_again_updates_the_same_row(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->setProgressDeadline('2026-08-31', $admin);

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [
                'deadline_date' => '2026-09-30',
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [
                'deadline_date' => '2026-10-15',
            ])
            ->assertOk()
            ->assertJsonPath('data.tanggal_tenggat', '2026-10-15');

        $this->assertDatabaseCount('deadlines', 2);
        $this->assertSame('2026-10-15', Deadline::finalReport()->deadline_date->toDateString());
    }

    public function test_detail_shows_the_final_report_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->setProgressDeadline('2026-08-31', $admin);

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.final_report.update'), [
                'deadline_date' => '2026-09-30',
            ])
            ->assertOk();

        [$owner, $proposal] = $this->createProposal('Kegiatan Detail Laporan Akhir');

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('batas_laporan_kemajuan', '2026-08-31')
            ->assertJsonPath('batas_laporan_akhir', '2026-09-30');
    }

    public function test_detail_returns_null_final_deadline_when_not_set(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');

        [$owner, $proposal] = $this->createProposal('Kegiatan Tanpa Tenggat Akhir');

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('batas_laporan_akhir', null);
    }

    private function setProgressDeadline(string $date, ?User $admin = null): Deadline
    {
        return Deadline::create([
            'type' => Deadline::TYPE_PROGRESS_REPORT,
            'deadline_date' => $date,
            'set_by' => $admin?->id,
        ]);
    }

    private function createProposal(string $judul): array
    {
        $owner = $this->createUser('Dosen Pengusul', 'Dosen Pengusul');

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Pengabdian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ]);

        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => $judul,
            'abstrak' => 'Abstrak kegiatan.',
            'keyword' => 'kegiatan',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Umum',
        ]);

        return [$owner, $proposal->fresh()];
    }

    private function createUser(string $role, string $name): User
    {
        return User::create([
            'name' => $name,
            'role' => $role,
        ]);
    }
}
