<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentLetterTest extends TestCase
{
    use RefreshDatabase;

    public function test_proposal_owner_can_upload_a_pdf_assignment_letter(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => $this->pdfFile('surat-tugas.pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assignment_letters', [
            'proposal_id' => $proposal->id,
            'uploaded_by' => $owner->id,
            'original_name' => 'surat-tugas.pdf',
        ]);

        $letter = $proposal->assignmentLetter()->firstOrFail();
        Storage::disk('local')->assertExists($letter->file_path);
    }

    public function test_assignment_letter_upload_returns_json_for_api_callers(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->postJson(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => $this->pdfFile('surat-tugas.pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('assignment_letter.original_name', 'surat-tugas.pdf');
    }

    public function test_non_pdf_assignment_letter_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => UploadedFile::fake()->createWithContent('surat-tugas.txt', 'bukan pdf'),
            ])
            ->assertSessionHasErrors('file_surat_tugas');

        $this->assertDatabaseCount('assignment_letters', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_assignment_letter_with_invalid_pdf_content_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => UploadedFile::fake()->createWithContent('surat-tugas.pdf', 'bukan pdf'),
            ])
            ->assertSessionHasErrors([
                'file_surat_tugas' => 'Surat tugas harus berupa PDF yang valid.',
            ]);

        $this->assertDatabaseCount('assignment_letters', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_assignment_letter_larger_than_five_megabytes_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => UploadedFile::fake()->create('surat-tugas.pdf', 5121, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'file_surat_tugas' => 'Ukuran surat tugas maksimal 5 MB.',
            ]);

        $this->assertDatabaseCount('assignment_letters', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_assignment_letter_cannot_be_uploaded_before_the_contract_exists(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal(withContract: false);

        $this->actingAs($owner)
            ->post(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => $this->pdfFile('surat-tugas.pdf'),
            ])
            ->assertSessionHasErrors([
                'file_surat_tugas' => 'Surat tugas hanya dapat diunggah setelah dokumen kontrak tersedia.',
            ]);

        $this->assertDatabaseCount('assignment_letters', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_assignment_letter_can_be_uploaded_with_a_contract_before_the_final_decision(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal([
            'status_progress' => 3,
            'status_keputusan' => null,
        ]);

        $this->actingAs($owner)
            ->post(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => $this->pdfFile('surat-tugas.pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('assignment_letters', 1);
    }

    public function test_non_owner_cannot_upload_an_assignment_letter(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposal();
        $otherUser = $this->createUser('Dosen Pengusul');

        $this->actingAs($otherUser)
            ->post(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => $this->pdfFile('surat-tugas.pdf'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('assignment_letters', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_owner_can_download_the_assignment_letter(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();
        $this->uploadLetter($owner, $proposal);

        $this->actingAs($owner)
            ->get(route('dosen.proposal.assignment_letter.download', $proposal))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_active_penanggung_jawab_can_download_the_assignment_letter(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();
        $this->uploadLetter($owner, $proposal);

        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab');
        $proposal->update(['penanggung_jawab_id' => $penanggungJawab->id]);

        $this->actingAs($penanggungJawab)
            ->get(route('dosen.proposal.assignment_letter.download', $proposal))
            ->assertOk();
    }

    public function test_admin_can_download_the_assignment_letter(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();
        $this->uploadLetter($owner, $proposal);

        $this->actingAs($this->createUser('Admin'))
            ->get(route('dosen.proposal.assignment_letter.download', $proposal))
            ->assertOk();
    }

    public function test_approved_dosen_member_cannot_download_the_assignment_letter(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();
        $this->uploadLetter($owner, $proposal);

        $proposal->anggotaDosen()->create([
            'nidn' => '1234567890',
            'nama' => 'Anggota Dosen',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);
        $member = $this->createUser('Dosen', ['nidn' => '1234567890']);

        $this->actingAs($member)
            ->get(route('dosen.proposal.assignment_letter.download', $proposal))
            ->assertForbidden();
    }

    public function test_unrelated_user_cannot_download_the_assignment_letter(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();
        $this->uploadLetter($owner, $proposal);

        $this->actingAs($this->createUser('Dosen Pengusul'))
            ->get(route('dosen.proposal.assignment_letter.download', $proposal))
            ->assertForbidden();
    }

    public function test_guest_cannot_upload_an_assignment_letter(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposal();

        $this->post(route('dosen.proposal.assignment_letter.store', $proposal), [
            'file_surat_tugas' => $this->pdfFile('surat-tugas.pdf'),
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('assignment_letters', 0);
    }

    public function test_download_returns_not_found_when_the_assignment_letter_does_not_exist(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->get(route('dosen.proposal.assignment_letter.download', $proposal))
            ->assertNotFound();
    }

    public function test_reuploading_replaces_the_previous_assignment_letter(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->uploadLetter($owner, $proposal, 'surat-tugas-lama.pdf');
        $oldPath = $proposal->assignmentLetter()->firstOrFail()->file_path;

        $this->uploadLetter($owner, $proposal, 'surat-tugas-baru.pdf');
        $letter = $proposal->assignmentLetter()->firstOrFail();

        $this->assertSame(1, $proposal->assignmentLetter()->count());
        $this->assertSame('surat-tugas-baru.pdf', $letter->original_name);
        $this->assertNotSame($oldPath, $letter->file_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($letter->file_path);
    }

    private function uploadLetter(User $owner, Proposal $proposal, string $name = 'surat-tugas.pdf'): void
    {
        $this->actingAs($owner)
            ->post(route('dosen.proposal.assignment_letter.store', $proposal), [
                'file_surat_tugas' => $this->pdfFile($name),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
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
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\nSurat tugas kegiatan");
    }

    private function createUser(string $role, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $role,
            'role' => $role,
        ], $attributes));
    }
}
