<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProposalDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_owner_can_select_multiple_supporting_documents_with_remaining_quota(): void
    {
        Storage::fake('local');
        [$user, $proposal] = $this->createProposal();
        $this->createDocument($proposal);

        $this->actingAs($user)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('1/3 berkas')
            ->assertSee('id="supporting-document-upload-form"', false)
            ->assertSee('name="supporting_documents[]"', false)
            ->assertSee('multiple', false)
            ->assertSee('Pilih maksimal 2 berkas lagi.');
    }

    public function test_proposal_owner_can_upload_a_pdf_and_metadata_is_saved(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $proposal] = $this->createProposal();
        $maxFileSize = 5 * 1024 * 1024;
        $upload = UploadedFile::fake()->createWithContent(
            'mitra.pdf',
            "%PDF-1.4\n".str_repeat('x', $maxFileSize - 9)
        );

        $this->actingAs($user)
            ->postJson(route('dosen.proposal.documents.store', $proposal), [
                'file_document' => $upload,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('document.original_name', 'mitra.pdf')
            ->assertJsonPath('document.file_size', $maxFileSize);

        $document = $proposal->lampiran()->where('kategori', 'dokumen')->firstOrFail();
        $this->assertSame('mitra.pdf', $document->judul);
        $this->assertMatchesRegularExpression('/^lampiran\/[A-Za-z0-9]+\.pdf$/', $document->file_path);
        Storage::disk('local')->assertExists($document->file_path);
    }

    public function test_fourth_supporting_document_is_rejected_without_storing_it(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $proposal] = $this->createProposal();

        for ($index = 0; $index < 3; $index++) {
            $this->actingAs($user)
                ->postJson(route('dosen.proposal.documents.store', $proposal), [
                    'file_document' => $this->pdfUpload(),
                ])
                ->assertCreated();
        }

        $this->actingAs($user)
            ->postJson(route('dosen.proposal.documents.store', $proposal), [
                'file_document' => $this->pdfUpload(),
            ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.file_document.0',
                'Maksimal 3 dokumen pendukung dapat diunggah pada satu proposal.'
            );

        $this->assertSame(3, $proposal->lampiran()->where('kategori', 'dokumen')->count());
        $this->assertCount(3, Storage::disk('local')->allFiles('lampiran'));
    }

    public function test_legacy_document_upload_cannot_bypass_the_three_document_limit(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $proposal] = $this->createProposal();
        for ($index = 0; $index < 3; $index++) {
            $this->createDocument($proposal);
        }

        $this->actingAs($user)
            ->postJson(route('dosen.lampiran.store', $proposal), [
                'kategori' => 'dokumen',
                'judul' => 'Dokumen tambahan',
                'file_upload' => $this->pdfUpload(),
            ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.file_document.0',
                'Maksimal 3 dokumen pendukung dapat diunggah pada satu proposal.'
            );

        $this->assertSame(3, $proposal->lampiran()->where('kategori', 'dokumen')->count());
    }

    public function test_legacy_non_document_lampiran_upload_uses_private_storage(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $proposal] = $this->createProposal();

        $this->actingAs($user)
            ->post(route('dosen.lampiran.store', $proposal), [
                'kategori' => 'artikel',
                'judul' => 'Artikel Ilmiah',
                'file_upload' => $this->pdfUpload(),
            ])
            ->assertRedirect();

        $document = $proposal->lampiran()->where('kategori', 'artikel')->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);
    }

    public function test_non_pdf_and_pdf_over_five_megabytes_are_rejected(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $proposal] = $this->createProposal();

        $this->actingAs($user)
            ->postJson(route('dosen.proposal.documents.store', $proposal), [
                'file_document' => UploadedFile::fake()->createWithContent('mitra.pdf', 'not a PDF'),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.file_document.0', 'Dokumen pendukung harus berupa PDF yang valid.');

        $maxFileSize = 5 * 1024 * 1024;
        $oversizedPdf = UploadedFile::fake()->createWithContent(
            'large.pdf',
            "%PDF-1.4\n".str_repeat('x', $maxFileSize - 7)
        );

        $this->actingAs($user)
            ->postJson(route('dosen.proposal.documents.store', $proposal), [
                'file_document' => $oversizedPdf,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.file_document.0', 'Ukuran dokumen pendukung maksimal 5 MB.');

        $this->assertSame(0, $proposal->lampiran()->where('kategori', 'dokumen')->count());
        $this->assertSame([], Storage::disk('local')->allFiles('lampiran'));
    }

    public function test_submitted_proposal_owner_can_delete_a_supporting_document_before_final_decision(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $proposal] = $this->createProposal(status: 1);
        $document = $this->createDocument($proposal);

        $this->actingAs($user)
            ->deleteJson(route('dosen.proposal.documents.destroy', [$proposal, $document]))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(0, $proposal->lampiran()->where('kategori', 'dokumen')->count());
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_non_owner_cannot_upload_or_delete_another_users_document(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$owner, $proposal] = $this->createProposal();
        $document = $this->createDocument($proposal);
        $otherUser = User::create([
            'name' => 'Dosen lain',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($otherUser)
            ->postJson(route('dosen.proposal.documents.store', $proposal), [
                'file_document' => $this->pdfUpload(),
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->deleteJson(route('dosen.proposal.documents.destroy', [$proposal, $document]))
            ->assertForbidden();

        $this->assertSame(1, $proposal->lampiran()->where('kategori', 'dokumen')->count());
        Storage::disk('local')->assertExists($document->file_path);
    }

    public function test_owner_can_manage_supporting_documents_after_submission_before_final_decision(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $proposal] = $this->createProposal(status: 1);
        $document = $this->createDocument($proposal);

        $this->actingAs($user)
            ->postJson(route('dosen.proposal.documents.store', $proposal), [
                'file_document' => $this->pdfUpload(),
            ])
            ->assertCreated();

        $this->actingAs($user)
            ->deleteJson(route('dosen.proposal.documents.destroy', [$proposal, $document]))
            ->assertOk();

        $this->assertSame(1, $proposal->lampiran()->where('kategori', 'dokumen')->count());
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_supporting_documents_cannot_be_changed_after_final_decision(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $proposal] = $this->createProposal(status: 1);
        $proposal->update(['status_keputusan' => 'Didanai']);
        $document = $this->createDocument($proposal);

        $this->actingAs($user)
            ->postJson(route('dosen.proposal.documents.store', $proposal), [
                'file_document' => $this->pdfUpload(),
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->deleteJson(route('dosen.proposal.documents.destroy', [$proposal, $document]))
            ->assertForbidden();

        $this->assertSame(1, $proposal->lampiran()->where('kategori', 'dokumen')->count());
        Storage::disk('local')->assertExists($document->file_path);
    }

    public function test_uploaded_documents_remain_manageable_in_dosen_view_until_final_decision(): void
    {
        Storage::fake('local');
        [$user, $proposal] = $this->createProposal(status: 1);

        $this->actingAs($user)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('id="supporting-document-upload-form"', false);

        $proposal->update(['status_keputusan' => 'Didanai']);

        $this->actingAs($user)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertDontSee('id="supporting-document-upload-form"', false);
    }

    public function test_upload_requires_the_main_proposal_file_to_exist(): void
    {
        Storage::fake('local');
        [$user, $proposal] = $this->createProposal(hasMainFile: false);

        $this->actingAs($user)
            ->postJson(route('dosen.proposal.documents.store', $proposal), [
                'file_document' => $this->pdfUpload(),
            ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.file_document.0',
                'Unggah berkas proposal utama sebelum menambahkan dokumen pendukung.'
            );

        $this->assertSame(0, $proposal->lampiran()->where('kategori', 'dokumen')->count());
    }

    private function createProposal(bool $hasMainFile = true, int $status = 0): array
    {
        $user = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);
        $mainFilePath = $hasMainFile ? 'proposal_files/main.pdf' : null;

        if ($mainFilePath) {
            Storage::disk('local')->put($mainFilePath, "%PDF-1.4\nMain proposal");
        }

        $proposal = Proposal::create([
            'user_id' => $user->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'status_progress' => $status,
            'file_proposal' => $mainFilePath,
        ]);

        return [$user, $proposal];
    }

    private function createDocument(Proposal $proposal): ProposalLampiran
    {
        $path = 'lampiran/existing.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\nExisting document");

        return $proposal->lampiran()->create([
            'kategori' => 'dokumen',
            'judul' => 'existing.pdf',
            'file_path' => $path,
        ]);
    }

    private function pdfUpload(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('mitra.pdf', "%PDF-1.4\nSupport document");
    }
}
