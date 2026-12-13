<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_upload_multiple_activity_documents(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [
                    UploadedFile::fake()->image('foto-kegiatan.jpg', 640, 480),
                    UploadedFile::fake()->image('poster-kegiatan.png', 300, 300),
                    $this->pdfFile('laporan-kegiatan.pdf'),
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('activity_documents', 3);
        $this->assertDatabaseHas('activity_documents', [
            'proposal_id' => $proposal->id,
            'uploaded_by' => $owner->id,
            'original_name' => 'foto-kegiatan.jpg',
            'mime_type' => 'image/jpeg',
        ]);

        foreach ($proposal->activityDocuments()->get() as $document) {
            $this->assertStringStartsWith("activity-documents/{$proposal->id}/", $document->file_path);
            Storage::disk('local')->assertExists($document->file_path);
        }

        $this->assertTrue($proposal->hasActivityDocumentation());
    }

    public function test_activity_document_upload_returns_json_for_api_callers(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->postJson(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [$this->pdfFile('laporan-kegiatan.pdf')],
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('documents.0.original_name', 'laporan-kegiatan.pdf');
    }

    public function test_empty_activity_document_upload_is_rejected(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [],
            ])
            ->assertSessionHasErrors('files');

        $this->assertDatabaseCount('activity_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_unsupported_activity_document_type_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [UploadedFile::fake()->createWithContent('catatan.txt', 'bukan dokumentasi')],
            ])
            ->assertSessionHasErrors('files.0');

        $this->assertDatabaseCount('activity_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_activity_document_larger_than_five_megabytes_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [UploadedFile::fake()->create('foto-kegiatan.jpg', 5121, 'image/jpeg')],
            ])
            ->assertSessionHasErrors(['files.0' => 'Ukuran setiap berkas dokumentasi maksimal 5 MB.']);

        $this->assertDatabaseCount('activity_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_pdf_with_invalid_content_is_rejected_and_not_stored(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->post(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [UploadedFile::fake()->createWithContent('laporan.pdf', 'bukan pdf')],
            ])
            ->assertSessionHasErrors(['files' => 'Berkas PDF dokumentasi kegiatan tidak valid.']);

        $this->assertDatabaseCount('activity_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_activity_document_cannot_be_uploaded_for_a_non_pengabdian_proposal(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal(['kategori' => 'Penelitian']);

        $this->actingAs($owner)
            ->post(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [$this->pdfFile('laporan-kegiatan.pdf')],
            ])
            ->assertSessionHasErrors([
                'files' => 'Dokumentasi kegiatan hanya dapat diunggah untuk proposal Pengabdian.',
            ]);

        $this->assertDatabaseCount('activity_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_activity_document_cannot_be_uploaded_for_a_proposal_that_is_not_funded(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal(['status_keputusan' => null]);

        $this->actingAs($owner)
            ->post(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [$this->pdfFile('laporan-kegiatan.pdf')],
            ])
            ->assertSessionHasErrors([
                'files' => 'Dokumentasi kegiatan hanya dapat diunggah untuk proposal yang sudah Didanai.',
            ]);

        $this->assertDatabaseCount('activity_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_non_owner_cannot_upload_an_activity_document(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposal();
        $otherUser = $this->createUser('Dosen Pengusul');

        $this->actingAs($otherUser)
            ->post(route('dosen.proposal.activity_documents.store', $proposal), [
                'files' => [$this->pdfFile('laporan-kegiatan.pdf')],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('activity_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_guest_cannot_upload_an_activity_document(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposal();

        $this->post(route('dosen.proposal.activity_documents.store', $proposal), [
            'files' => [$this->pdfFile('laporan-kegiatan.pdf')],
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('activity_documents', 0);
    }

    public function test_proposal_without_documents_has_no_activity_documentation(): void
    {
        [, $proposal] = $this->createProposal();

        $this->assertFalse($proposal->hasActivityDocumentation());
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

    private function pdfFile(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\nDokumentasi kegiatan pengabdian");
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'role' => $role,
        ]);
    }
}
