<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Deadline;
use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProgressReportDeadlineTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_set_progress_report_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [
                'deadline_date' => '2026-08-31',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'laporan_kemajuan')
            ->assertJsonPath('data.tanggal_tenggat', '2026-08-31');

        $deadline = Deadline::query()->where('type', Deadline::TYPE_PROGRESS_REPORT)->firstOrFail();

        $this->assertSame('2026-08-31', $deadline->deadline_date->toDateString());
        $this->assertSame($admin->id, $deadline->set_by);
    }

    public function test_setting_the_deadline_again_updates_the_same_row(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [
                'deadline_date' => '2026-08-31',
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [
                'deadline_date' => '2026-09-15',
            ])
            ->assertOk()
            ->assertJsonPath('data.tanggal_tenggat', '2026-09-15');

        $this->assertDatabaseCount('deadlines', 1);

        $deadline = Deadline::query()->where('type', Deadline::TYPE_PROGRESS_REPORT)->firstOrFail();
        $this->assertSame('2026-09-15', $deadline->deadline_date->toDateString());
    }

    public function test_today_is_allowed_as_the_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [
                'deadline_date' => '2026-06-15',
            ])
            ->assertOk()
            ->assertJsonPath('data.tanggal_tenggat', '2026-06-15');
    }

    public function test_empty_deadline_is_rejected(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deadline_date');

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_deadline_before_today_is_rejected(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [
                'deadline_date' => '2026-06-14',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deadline_date');

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_non_admin_cannot_set_the_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');

        $users = [
            $this->createUser('Dosen Pengusul', 'Pengusul'),
            $this->createUser('Dosen Penanggung Jawab', 'PJ Kegiatan'),
            $this->createUser('Dekan', 'Dekan Fakultas'),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)
                ->putJson(route('admin.deadlines.progress_report.update'), [
                    'deadline_date' => '2026-08-31',
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->put(route('admin.deadlines.progress_report.update'), [
            'deadline_date' => '2026-08-31',
        ])->assertRedirect(route('login'));
    }

    public function test_recap_uses_the_admin_deadline_for_every_kegiatan(): void
    {
        Carbon::setTestNow('2026-08-01 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [
                'deadline_date' => '2026-08-15',
            ])
            ->assertOk();

        [$firstOwner, $first] = $this->createProposal('Kegiatan Pertama');
        [$secondOwner, $second] = $this->createProposal('Kegiatan Kedua');
        $this->addContract($first, $firstOwner, '2026-06-01');
        $this->addContract($second, $secondOwner, '2026-07-01');

        $response = $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk();

        $rows = collect($response->json('data'))->keyBy('id');

        $this->assertSame('2026-08-15', $rows[$first->id]['batas_laporan']);
        $this->assertSame('2026-08-15', $rows[$second->id]['batas_laporan']);
        $this->assertSame('belum', $rows[$first->id]['status_laporan']['kode']);
    }

    public function test_recap_marks_reports_as_late_after_the_admin_deadline(): void
    {
        Carbon::setTestNow('2026-08-01 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [
                'deadline_date' => '2026-08-15',
            ])
            ->assertOk();

        [$owner, $proposal] = $this->createProposal('Kegiatan Terlambat');
        $this->addContract($proposal, $owner, '2026-06-01');

        Carbon::setTestNow('2026-08-20 08:00:00');

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.batas_laporan', '2026-08-15')
            ->assertJsonPath('data.0.status_laporan.kode', 'terlambat')
            ->assertJsonPath('data.0.status_laporan.label', 'Terlambat');
    }

    public function test_detail_shows_the_admin_deadline_on_the_kegiatan_page(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->putJson(route('admin.deadlines.progress_report.update'), [
                'deadline_date' => '2026-08-31',
            ])
            ->assertOk();

        [$owner, $proposal] = $this->createProposal('Kegiatan Detail');

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('batas_laporan_kemajuan', '2026-08-31');
    }

    public function test_detail_falls_back_to_the_contract_date_without_an_admin_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        config(['sipengmas.progress_report_due_days' => 30]);

        [$owner, $proposal] = $this->createProposal('Kegiatan Tanpa Tenggat Admin');
        $this->addContract($proposal, $owner, '2026-06-01');

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('batas_laporan_kemajuan', '2026-07-01');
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

    private function addContract(Proposal $proposal, User $uploader, string $contractDate): Contract
    {
        return Contract::create([
            'proposal_id' => $proposal->id,
            'contract_number' => '001/KONTRAK/2026',
            'contract_date' => $contractDate,
            'file_path' => 'contracts/kontrak.pdf',
            'original_name' => 'kontrak.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $uploader->id,
        ]);
    }

    private function createUser(string $role, string $name): User
    {
        return User::create([
            'name' => $name,
            'role' => $role,
        ]);
    }
}
