<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Deadline;
use App\Models\ProgressReport;
use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProgressReportRecapTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_see_report_status_for_each_kegiatan(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        config(['sipengmas.progress_report_due_days' => 30]);

        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        [$owner, $reported] = $this->createProposal('Kegiatan Sudah Lapor', 'Dosen Pengusul');
        $this->addProgressReport($reported, $owner);

        [$pendingOwner, $pending] = $this->createProposal('Kegiatan Belum Lapor', 'Dosen Pengusul');
        $this->addContract($pending, $pendingOwner, '2026-06-01');

        [$lateOwner, $late] = $this->createProposal('Kegiatan Terlambat', 'Dosen Pengusul');
        $this->addContract($late, $lateOwner, '2026-05-01');

        $response = $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk();

        $rows = collect($response->json('data'))->keyBy('id');

        $this->assertSame('sudah', $rows[$reported->id]['status_laporan']['kode']);
        $this->assertSame('Sudah', $rows[$reported->id]['status_laporan']['label']);
        $this->assertSame(1, $rows[$reported->id]['jumlah_laporan']);
        $this->assertNull($rows[$reported->id]['batas_laporan']);

        $this->assertSame('belum', $rows[$pending->id]['status_laporan']['kode']);
        $this->assertSame('2026-07-01', $rows[$pending->id]['batas_laporan']);

        $this->assertSame('terlambat', $rows[$late->id]['status_laporan']['kode']);
        $this->assertSame('2026-05-31', $rows[$late->id]['batas_laporan']);
    }

    public function test_recap_exposes_the_fields_needed_by_the_monitoring_table(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');

        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Kegiatan');
        [$owner, $proposal] = $this->createProposal('Judul Kegiatan Rekap', 'Dosen Pengusul', [
            'penanggung_jawab_id' => $penanggungJawab->id,
        ]);
        $proposal->outputs()->create([
            'uploaded_by' => $owner->id,
            'type' => 'jurnal',
            'title' => 'Artikel Jurnal',
            'journal_name' => 'Jurnal Uji',
            'status' => 'Published',
            'url_or_doi' => 'https://doi.org/10.1234/recap',
        ]);
        $proposal->outputs()->create([
            'uploaded_by' => $owner->id,
            'type' => 'paten',
            'title' => 'Paten Uji',
            'journal_name' => 'IDP000123456',
            'status' => 'Terdaftar',
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $proposal->id)
            ->assertJsonPath('data.0.judul', 'Judul Kegiatan Rekap')
            ->assertJsonPath('data.0.pengusul', 'Dosen Pengusul')
            ->assertJsonPath('data.0.kategori', 'Pengabdian')
            ->assertJsonPath('data.0.tahun_pelaksanaan', 2026)
            ->assertJsonPath('data.0.penanggung_jawab', 'PJ Kegiatan')
            ->assertJsonPath('data.0.status_laporan.kode', 'belum')
            ->assertJsonPath('data.0.jumlah_laporan', 0)
            ->assertJsonPath('data.0.laporan_terakhir', null)
            ->assertJsonPath('data.0.status_luaran.jurnal.jumlah', 1)
            ->assertJsonPath('data.0.status_luaran.jurnal.terkumpul', true)
            ->assertJsonPath('data.0.status_luaran.manuskrip.jumlah', 0)
            ->assertJsonPath('data.0.status_luaran.manuskrip.terkumpul', false)
            ->assertJsonPath('data.0.status_luaran.paten.jumlah', 1)
            ->assertJsonPath('data.0.status_luaran.paten.terkumpul', true);
    }

    public function test_penanggung_jawab_can_see_the_recap(): void
    {
        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Kegiatan');
        $this->createProposal('Kegiatan Pantauan', 'Dosen Pengusul');

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_regular_pengusul_is_forbidden_from_the_recap(): void
    {
        $pengusul = $this->createUser('Dosen Pengusul', 'Pengusul Biasa');
        $this->createProposal('Kegiatan Rahasia', 'Dosen Pengusul');

        $this->actingAs($pengusul)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertForbidden();

        $this->actingAs($pengusul)
            ->get(route('pemantauan_laporan_kegiatan.index'))
            ->assertForbidden();
    }

    public function test_admin_and_penanggung_jawab_can_open_the_monitoring_page(): void
    {
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->actingAs($admin)
            ->get(route('pemantauan_laporan_kegiatan.index'))
            ->assertOk()
            ->assertSee('Pemantauan Pengumpulan Laporan Kegiatan')
            ->assertSee('progress-status-filter', false)
            ->assertSee('Luaran Jurnal')
            ->assertSee('Luaran Manuskrip')
            ->assertSee('Luaran Paten');

        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Kegiatan');
        $this->actingAs($penanggungJawab)
            ->get(route('pemantauan_laporan_kegiatan.index'))
            ->assertOk();
    }

    public function test_other_roles_cannot_access_the_recap(): void
    {
        $dekan = $this->createUser('Dekan', 'Dekan Fakultas');

        $this->actingAs($dekan)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('api.rekap_laporan_kegiatan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_status_filter_only_returns_matching_rows(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        config(['sipengmas.progress_report_due_days' => 30]);

        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        [$reportedOwner, $reported] = $this->createProposal('Sudah Lapor', 'Dosen Pengusul');
        $this->addProgressReport($reported, $reportedOwner);

        [$lateOwner, $late] = $this->createProposal('Terlambat Lapor', 'Dosen Pengusul');
        $this->addContract($late, $lateOwner, '2026-05-01');

        $this->createProposal('Belum Lapor', 'Dosen Pengusul');

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index', ['status' => 'terlambat']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $late->id)
            ->assertJsonPath('data.0.status_laporan.kode', 'terlambat');
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index', ['status' => 'entah']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_year_category_and_search_filters_are_applied(): void
    {
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->createProposal('Kegiatan Pengabdian 2026', 'Dosen Pengusul', [
            'tahun_pelaksanaan' => 2026,
            'kategori' => 'Pengabdian',
        ]);
        $this->createProposal('Kegiatan Penelitian 2026', 'Dosen Pengusul', [
            'tahun_pelaksanaan' => 2026,
            'kategori' => 'Penelitian',
        ]);
        $this->createProposal('Kegiatan Pengabdian 2025', 'Dosen Pengusul', [
            'tahun_pelaksanaan' => 2025,
            'kategori' => 'Pengabdian',
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index', [
                'tahun' => 2026,
                'kategori' => 'Pengabdian',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Kegiatan Pengabdian 2026');

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index', ['search' => 'Penelitian']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Kegiatan Penelitian 2026');

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index', ['search' => 'Dosen']))
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_only_funded_proposals_are_listed(): void
    {
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->createProposal('Kegiatan Didanai', 'Dosen Pengusul');

        $this->createProposal('Kegiatan Ditolak', 'Dosen Pengusul', [
            'status_keputusan' => 'Ditolak',
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Kegiatan Didanai');
    }

    public function test_deadline_prefers_contract_date_over_decision_date(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        config(['sipengmas.progress_report_due_days' => 10]);

        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        [$owner, $proposal] = $this->createProposal('Kegiatan Kontrak', 'Dosen Pengusul', [
            'keputusan_pada' => '2026-05-01 10:00:00',
        ]);
        $this->addContract($proposal, $owner, '2026-06-10');

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.batas_laporan', '2026-06-20')
            ->assertJsonPath('data.0.status_laporan.kode', 'belum');
    }

    public function test_admin_configured_deadline_overrides_the_calculated_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        [$owner, $proposal] = $this->createProposal('Kegiatan Tenggat Admin', 'Dosen Pengusul');
        $this->addContract($proposal, $owner, '2026-06-01');
        Deadline::create([
            'type' => Deadline::TYPE_PROGRESS_REPORT,
            'deadline_date' => '2026-06-10',
            'set_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.batas_laporan', '2026-06-10')
            ->assertJsonPath('data.0.status_laporan.kode', 'terlambat');
    }

    public function test_deadline_falls_back_to_decision_date_without_a_contract(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        config(['sipengmas.progress_report_due_days' => 10]);

        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->createProposal('Kegiatan Tanpa Kontrak', 'Dosen Pengusul', [
            'keputusan_pada' => '2026-06-01 10:00:00',
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.batas_laporan', '2026-06-11')
            ->assertJsonPath('data.0.status_laporan.kode', 'terlambat');
    }

    public function test_proposal_without_deadline_source_is_marked_belum(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');

        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $this->createProposal('Kegiatan Tanpa Tanggal', 'Dosen Pengusul', [
            'keputusan_pada' => null,
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.batas_laporan', null)
            ->assertJsonPath('data.0.status_laporan.kode', 'belum');
    }

    public function test_report_submitted_after_the_deadline_is_still_marked_sudah(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');

        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        [$owner, $proposal] = $this->createProposal('Kegiatan Telat Lapor', 'Dosen Pengusul');
        $this->addContract($proposal, $owner, '2026-04-01');
        $this->addProgressReport($proposal, $owner);

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.status_laporan.kode', 'sudah');
    }

    public function test_recap_is_paginated(): void
    {
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        foreach (range(1, 3) as $index) {
            $this->createProposal("Kegiatan {$index}", 'Dosen Pengusul');
        }

        $this->actingAs($admin)
            ->getJson(route('api.rekap_laporan_kegiatan.index', ['per_page' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total', 3)
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('last_page', 2);
    }

    private function createProposal(string $judul, string $ownerName, array $attributes = []): array
    {
        $owner = $this->createUser('Dosen Pengusul', $ownerName);

        $proposal = Proposal::create(array_merge([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Pengabdian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ], $attributes));

        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => $judul,
            'abstrak' => 'Abstrak kegiatan.',
            'keyword' => 'kegiatan',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Umum',
        ]);

        return [$owner, $proposal];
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

    private function addProgressReport(Proposal $proposal, User $uploader): ProgressReport
    {
        return ProgressReport::create([
            'proposal_id' => $proposal->id,
            'uploaded_by' => $uploader->id,
            'original_name' => 'laporan-kemajuan.pdf',
            'file_path' => 'progress-reports/laporan-kemajuan.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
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
