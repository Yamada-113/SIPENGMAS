<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContractUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_contract_metadata_and_pdf(): void
    {
        Storage::fake('local');
        [$admin, $proposal] = $this->createAdminAndProposal();

        $this->actingAs($admin)
            ->post(route('admin.rekapitulasi.kontrak.store', $proposal), [
                'contract_number' => '001/KONTRAK/2026',
                'contract_date' => '2026-12-12',
                'contract_file' => $this->pdfFile('kontrak.pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Dokumen kontrak berhasil diunggah.');

        $contract = $proposal->contract()->firstOrFail();
        $this->assertSame('001/KONTRAK/2026', $contract->contract_number);
        $this->assertSame('2026-12-12', $contract->contract_date->format('Y-m-d'));
        $this->assertSame('kontrak.pdf', $contract->original_name);
        Storage::disk('local')->assertExists($contract->file_path);
        Storage::disk('public')->assertMissing($contract->file_path);
    }

    public function test_contract_upload_is_rejected_when_proposal_is_not_funded(): void
    {
        Storage::fake('local');
        [$admin, $proposal] = $this->createAdminAndProposal([
            'status_progress' => 1,
            'status_keputusan' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.rekapitulasi.kontrak.store', $proposal), [
                'contract_number' => '001/KONTRAK/2026',
                'contract_date' => '2026-12-12',
                'contract_file' => $this->pdfFile('kontrak.pdf'),
            ])
            ->assertSessionHasErrors([
                'contract_file' => 'Dokumen kontrak hanya dapat diunggah pada proposal berstatus Didanai.',
            ]);

        $this->assertDatabaseCount('contracts', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_non_pdf_contract_is_rejected_without_storage(): void
    {
        Storage::fake('local');
        [$admin, $proposal] = $this->createAdminAndProposal();

        $this->actingAs($admin)
            ->post(route('admin.rekapitulasi.kontrak.store', $proposal), [
                'contract_number' => '001/KONTRAK/2026',
                'contract_date' => '2026-12-12',
                'contract_file' => UploadedFile::fake()->createWithContent('kontrak.docx', 'bukan pdf'),
            ])
            ->assertSessionHasErrors('contract_file');

        $this->assertDatabaseCount('contracts', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_contract_over_ten_megabytes_is_rejected_without_storage(): void
    {
        Storage::fake('local');
        [$admin, $proposal] = $this->createAdminAndProposal();

        $this->actingAs($admin)
            ->post(route('admin.rekapitulasi.kontrak.store', $proposal), [
                'contract_number' => '001/KONTRAK/2026',
                'contract_date' => '2026-12-12',
                'contract_file' => UploadedFile::fake()->create('kontrak.pdf', 10241, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'contract_file' => 'Ukuran dokumen kontrak maksimal 10 MB.',
            ]);

        $this->assertDatabaseCount('contracts', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_non_admin_cannot_upload_or_download_contract(): void
    {
        Storage::fake('local');
        [$admin, $proposal] = $this->createAdminAndProposal();
        $contract = $proposal->contract()->create([
            'contract_number' => '001/KONTRAK/2026',
            'contract_date' => '2026-12-12',
            'file_path' => "contracts/{$proposal->id}/kontrak.pdf",
            'original_name' => 'kontrak.pdf',
            'file_size' => 100,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $admin->id,
        ]);
        Storage::disk('local')->put($contract->file_path, "%PDF-1.4\nKontrak");

        $dosen = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($dosen)
            ->post(route('admin.rekapitulasi.kontrak.store', $proposal), [
                'contract_number' => '002/KONTRAK/2026',
                'contract_date' => '2026-12-13',
                'contract_file' => $this->pdfFile('kontrak-baru.pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($dosen)
            ->get(route('admin.rekapitulasi.kontrak.download', $proposal))
            ->assertForbidden();

        $contract->refresh();
        $this->assertSame('001/KONTRAK/2026', $contract->contract_number);
        Storage::disk('local')->assertExists($contract->file_path);
    }

    private function createAdminAndProposal(array $attributes = []): array
    {
        $admin = User::create([
            'name' => 'Admin LPPM',
            'role' => 'Admin',
        ]);

        $owner = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $proposal = Proposal::create(array_merge([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Penelitian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ], $attributes));

        return [$admin, $proposal];
    }

    private function pdfFile(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\nKontrak proposal");
    }
}
