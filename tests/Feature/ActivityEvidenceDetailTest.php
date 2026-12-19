<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityEvidenceDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_activity_evidence_detail(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposalWithEvidence();

        $this->actingAs($owner)
            ->getJson(route('api.proposal.evidence.show', $proposal))
            ->assertOk()
            ->assertJsonPath('proposal.id', $proposal->id)
            ->assertJsonPath('proposal.judul', 'Kegiatan Pengabdian')
            ->assertJsonPath('surat_tugas.nama_berkas', 'surat-tugas.pdf')
            ->assertJsonPath('surat_tugas.url_unduh', route('dosen.proposal.assignment_letter.download', $proposal))
            ->assertJsonCount(2, 'dokumentasi')
            ->assertJsonPath('dokumentasi.0.nama_berkas', 'foto-1.jpg')
            ->assertJsonPath('dokumentasi.1.nama_berkas', 'dokumen.pdf')
            ->assertJsonPath('video_url', 'https://www.youtube.com/watch?v=abc123')
            ->assertJsonCount(2, 'media_links')
            ->assertJsonPath('media_links.0.url', 'https://www.kompas.com/berita-1')
            ->assertJsonPath('media_links.1.url', 'https://news.detik.com/berita-2');
    }

    public function test_admin_and_active_penanggung_jawab_can_view_evidence_detail(): void
    {
        Storage::fake('local');
        [, $proposal, $penanggungJawab] = $this->createProposalWithEvidence();
        $admin = $this->createUser('Admin', 'Admin');

        foreach ([$admin, $penanggungJawab] as $user) {
            $this->actingAs($user)
                ->getJson(route('api.proposal.evidence.show', $proposal))
                ->assertOk();
        }
    }

    public function test_approved_member_can_view_evidence_detail_but_assignment_letter_download_is_null(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposalWithEvidence();
        $member = $this->createUser('Dosen', 'Anggota', ['nidn' => '112233']);

        $this->actingAs($member)
            ->getJson(route('api.proposal.evidence.show', $proposal))
            ->assertOk()
            ->assertJsonPath('surat_tugas.nama_berkas', 'surat-tugas.pdf')
            ->assertJsonPath('surat_tugas.url_unduh', null);
    }

    public function test_unauthorized_user_cannot_view_evidence_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposalWithEvidence();
        $other = $this->createUser('Dosen Pengusul', 'Orang Lain');

        $this->actingAs($other)
            ->getJson(route('api.proposal.evidence.show', $proposal))
            ->assertForbidden();
    }

    public function test_guest_cannot_view_evidence_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposalWithEvidence();

        $this->getJson(route('api.proposal.evidence.show', $proposal))
            ->assertUnauthorized();
    }

    public function test_evidence_detail_returns_empty_sections_when_no_evidence_uploaded(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->getJson(route('api.proposal.evidence.show', $proposal))
            ->assertOk()
            ->assertJsonPath('surat_tugas', null)
            ->assertJsonPath('dokumentasi', [])
            ->assertJsonPath('video_url', null)
            ->assertJsonPath('media_links', []);
    }

    public function test_evidence_detail_does_not_expose_storage_paths(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposalWithEvidence();

        $response = $this->actingAs($owner)
            ->getJson(route('api.proposal.evidence.show', $proposal))
            ->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('assignment-letters/', $content);
        $this->assertStringNotContainsString('activity-documents/', $content);
        $this->assertStringNotContainsString('file_path', $content);
    }

    private function createProposalWithEvidence(): array
    {
        [$owner, $proposal, $penanggungJawab] = $this->createProposal();

        Storage::disk('local')->put("assignment-letters/{$proposal->id}/surat.pdf", "%PDF-1.4 surat");
        $proposal->assignmentLetter()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'surat-tugas.pdf',
            'file_path' => "assignment-letters/{$proposal->id}/surat.pdf",
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);

        Storage::disk('local')->put("activity-documents/{$proposal->id}/foto.jpg", 'jpg');
        Storage::disk('local')->put("activity-documents/{$proposal->id}/dok.pdf", "%PDF-1.4 doc");
        $proposal->activityDocuments()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'foto-1.jpg',
            'file_path' => "activity-documents/{$proposal->id}/foto.jpg",
            'file_size' => 500,
            'mime_type' => 'image/jpeg',
        ]);
        $proposal->activityDocuments()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'dokumen.pdf',
            'file_path' => "activity-documents/{$proposal->id}/dok.pdf",
            'file_size' => 800,
            'mime_type' => 'application/pdf',
        ]);

        $proposal->update(['video_url' => 'https://www.youtube.com/watch?v=abc123']);

        $proposal->mediaLinks()->create(['url' => 'https://www.kompas.com/berita-1']);
        $proposal->mediaLinks()->create(['url' => 'https://news.detik.com/berita-2']);

        // approved member
        $proposal->anggotaDosen()->create([
            'nidn' => '112233',
            'nama' => 'Anggota',
            'fakultas' => 'FTI',
            'prodi' => 'TI',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);

        return [$owner, $proposal->fresh(), $penanggungJawab];
    }

    private function createProposal(): array
    {
        $owner = $this->createUser('Dosen Pengusul', 'Ketua');
        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ');

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'penanggung_jawab_id' => $penanggungJawab->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Pengabdian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ]);

        $proposal->identitas()->create([
            'judul' => 'Kegiatan Pengabdian',
            'abstrak' => 'Abstrak',
            'keyword' => 'kegiatan',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Umum',
        ]);

        return [$owner, $proposal, $penanggungJawab];
    }

    private function createUser(string $role, string $name, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $name,
            'role' => $role,
        ], $attributes));
    }
}
