<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgressReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_proposal_owner_can_upload_a_pdf_progress_report(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => $this->pdfFile('laporan-kemajuan.pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('progress_reports', [
            'proposal_id' => $proposal->id,
            'uploaded_by' => $owner->id,
            'original_name' => 'laporan-kemajuan.pdf',
        ]);

        $report = $proposal->progressReports()->firstOrFail();
        Storage::disk('local')->assertExists($report->file_path);
    }

    public function test_progress_report_upload_returns_json_for_api_callers(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->postJson(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => $this->pdfFile('laporan-kemajuan.pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('report.original_name', 'laporan-kemajuan.pdf');
    }

    public function test_non_pdf_progress_report_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => UploadedFile::fake()->createWithContent('laporan.txt', 'bukan pdf'),
            ])
            ->assertSessionHasErrors('file_laporan');

        $this->assertDatabaseCount('progress_reports', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_progress_report_with_invalid_pdf_content_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => UploadedFile::fake()->createWithContent('laporan.pdf', 'bukan pdf'),
            ])
            ->assertSessionHasErrors(['file_laporan' => 'Laporan kemajuan harus berupa PDF yang valid.']);

        $this->assertDatabaseCount('progress_reports', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_progress_report_larger_than_ten_megabytes_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => UploadedFile::fake()->create('laporan.pdf', 10241, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['file_laporan' => 'Ukuran laporan kemajuan maksimal 10 MB.']);

        $this->assertDatabaseCount('progress_reports', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_progress_report_cannot_be_uploaded_before_the_contract_exists(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal(withContract: false);

        $this->actingAs($owner)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => $this->pdfFile('laporan-kemajuan.pdf'),
            ])
            ->assertSessionHasErrors([
                'file_laporan' => 'Laporan kemajuan hanya dapat diunggah setelah dokumen kontrak tersedia.',
            ]);

        $this->assertDatabaseCount('progress_reports', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_progress_report_cannot_be_uploaded_for_a_proposal_that_is_not_funded(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal(['status_keputusan' => null]);

        $this->actingAs($owner)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => $this->pdfFile('laporan-kemajuan.pdf'),
            ])
            ->assertSessionHasErrors([
                'file_laporan' => 'Laporan kemajuan hanya dapat diunggah untuk proposal yang sudah Didanai.',
            ]);

        $this->assertDatabaseCount('progress_reports', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_non_owner_cannot_upload_a_progress_report(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposal();
        $otherUser = $this->createUser('Dosen Pengusul');

        $this->actingAs($otherUser)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => $this->pdfFile('laporan-kemajuan.pdf'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('progress_reports', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_approved_dosen_member_can_upload_and_download_a_progress_report(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();
        $proposal->anggotaDosen()->create([
            'nidn' => '1234567890',
            'nama' => 'Anggota Dosen',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);
        $member = $this->createUser('Dosen Pengusul');
        $member->update(['nidn' => '1234567890']);

        $this->actingAs($member)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => $this->pdfFile('laporan-anggota.pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $report = $proposal->progressReports()->firstOrFail();

        $this->actingAs($member)
            ->get(route('dosen.proposal.progress_reports.download', [$proposal, $report]))
            ->assertOk();
    }

    public function test_unrelated_user_cannot_download_a_progress_report(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.progress_reports.store', $proposal), [
                'file_laporan' => $this->pdfFile('laporan-kemajuan.pdf'),
            ])
            ->assertRedirect();

        $report = $proposal->progressReports()->firstOrFail();
        $otherUser = $this->createUser('Dosen Pengusul');

        $this->actingAs($otherUser)
            ->get(route('dosen.proposal.progress_reports.download', [$proposal, $report]))
            ->assertForbidden();

        $this->assertSame($owner->id, $report->uploaded_by);
    }

    public function test_guest_cannot_upload_a_progress_report(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposal();

        $this->post(route('dosen.proposal.progress_reports.store', $proposal), [
            'file_laporan' => $this->pdfFile('laporan-kemajuan.pdf'),
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('progress_reports', 0);
    }

    private function createProposal(array $attributes = [], bool $withContract = true): array
    {
        $owner = $this->createUser('Dosen Pengusul');

        $proposal = Proposal::create(array_merge([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Penelitian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ], $attributes));

        if ($withContract) {
            $this->createContract($proposal);
        }

        return [$owner, $proposal];
    }

    private function createContract(Proposal $proposal): Contract
    {
        return $proposal->contract()->create([
            'contract_number' => '001/KONTRAK/2026',
            'contract_date' => '2026-12-12',
            'file_path' => "contracts/{$proposal->id}/kontrak.pdf",
            'original_name' => 'kontrak.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $proposal->user_id,
        ]);
    }

    private function pdfFile(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\nLaporan kemajuan kegiatan");
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'role' => $role,
        ]);
    }
}
