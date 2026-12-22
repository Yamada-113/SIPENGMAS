<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ProposalFileAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_admin_can_download_proposal_file(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();
        $admin = $this->createUser('Admin');

        foreach ([$owner, $admin] as $user) {
            $response = $this->actingAs($user)
                ->get(route('proposal.file.show', $proposal))
                ->assertOk()
                ->assertHeader('Content-Disposition');
            $this->assertStringStartsWith(
                'attachment;',
                $response->headers->get('Content-Disposition')
            );
        }
    }

    public function test_approved_member_can_download_a_supporting_attachment(): void
    {
        Storage::fake('local');
        $member = $this->createUser('Dosen');
        [, $proposal] = $this->createProposal();
        $proposal->anggotaDosen()->create([
            'nidn' => '112233',
            'nama' => 'Anggota Disetujui',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);
        $member->update(['nidn' => '112233']);
        $path = 'lampiran/perjanjian.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\nAgreement");
        $document = $proposal->lampiran()->create([
            'kategori' => 'dokumen',
            'judul' => 'Perjanjian Mitra',
            'file_path' => $path,
        ]);

        $this->actingAs($member)
            ->get(route('proposal.attachment.show', [$proposal, $document]))
            ->assertOk()
            ->assertHeader('Content-Disposition');
    }

    public function test_dekan_can_open_prodi_proposal_detail_and_download_its_file(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $dekan = $this->createUser('Dekan');
        [, $proposal] = $this->createProposal();
        $attachmentPath = 'lampiran/perjanjian.pdf';
        Storage::disk('local')->put($attachmentPath, "%PDF-1.4\nAgreement");
        $document = $proposal->lampiran()->create([
            'kategori' => 'dokumen',
            'judul' => 'Perjanjian Mitra',
            'file_path' => $attachmentPath,
        ]);

        $this->actingAs($dekan)
            ->get(route('dekan.monitoring.detail', $proposal))
            ->assertOk()
            ->assertSee('Dokumen Proposal')
            ->assertSee('Unduh File Proposal')
            ->assertSee('Proposal.pdf')
            ->assertSee(number_format(Storage::disk('local')->size($proposal->file_proposal) / 1048576, 2, ',', '.').' MB')
            ->assertSee(number_format(Storage::disk('local')->size($proposal->file_proposal), 0, ',', '.').' byte')
            ->assertSee('Dokumen Lampiran')
            ->assertSee('1 berkas')
            ->assertSee('Unduh Perjanjian Mitra')
            ->assertSee(route('proposal.attachment.show', [$proposal, $document]), false);

        $this->get(route('proposal.file.show', $proposal))
            ->assertOk();
    }

    public function test_non_dekan_cannot_open_dekan_proposal_detail_url(): void
    {
        [, $proposal] = $this->createProposal();
        $proposer = $this->createUser('Dosen Pengusul');

        $this->actingAs($proposer)
            ->get(route('dekan.monitoring.detail', $proposal))
            ->assertForbidden();
    }

    public function test_proposal_detail_links_to_protected_download_routes(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createProposal();
        $attachmentPath = 'lampiran/perjanjian.pdf';
        Storage::disk('local')->put($attachmentPath, "%PDF-1.4\nAgreement");
        $document = $proposal->lampiran()->create([
            'kategori' => 'dokumen',
            'judul' => 'Perjanjian Mitra',
            'file_path' => $attachmentPath,
        ]);

        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee(route('proposal.file.show', $proposal), false)
            ->assertSee(route('proposal.attachment.show', [$proposal, $document]), false)
            ->assertSee('Unduh File Proposal')
            ->assertSee('Unduh Perjanjian Mitra');
    }

    public function test_only_admin_can_open_admin_proposal_detail_by_url(): void
    {
        [, $proposal] = $this->createProposal();

        $roles = [
            'Dosen',
            'Dosen Pengusul',
            'Dekan',
            'Wakil Dekan 3',
            'Kepala Pusat 1',
            'Kepala Pusat 2',
            'Kepala Pusat 3',
            'Kepala Pusat 4',
            'Kepala Pusat 5',
            'Wakil Rektor 3',
            'Mahasiswa',
        ];

        foreach ($roles as $role) {
            $user = $this->createUser($role);

            $this->actingAs($user)
                ->get(route('admin.rekapitulasi.detail', $proposal))
                ->assertForbidden();
        }
    }

    public function test_other_pengusul_gets_forbidden_for_proposal_and_attachment_and_denial_is_logged(): void
    {
        Storage::fake('local');
        $otherUser = $this->createUser('Dosen Pengusul');
        [, $proposal] = $this->createProposal();
        $path = 'lampiran/private-attachment.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\nAttachment");
        $document = $proposal->lampiran()->create([
            'kategori' => 'dokumen',
            'judul' => 'Lampiran',
            'file_path' => $path,
        ]);

        Log::shouldReceive('warning')
            ->twice()
            ->with(
                'Proposal file access denied',
                Mockery::on(fn (array $context): bool => $context['user_id'] === $otherUser->id
                    && $context['proposal_id'] === $proposal->id
                    && in_array($context['file_type'], ['proposal', 'attachment'], true)
                    && isset($context['attempted_at'])
                    && isset($context['ip']))
            );

        $this->actingAs($otherUser)
            ->get(route('proposal.file.show', $proposal))
            ->assertForbidden();

        $this->get(route('proposal.attachment.show', [$proposal, $document]))
            ->assertForbidden();
    }

    public function test_guest_gets_unauthorized_and_denial_is_logged(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createProposal();

        Log::shouldReceive('warning')
            ->once()
            ->with(
                'Proposal file access denied',
                Mockery::on(fn (array $context): bool => $context['user_id'] === null
                    && $context['proposal_id'] === $proposal->id
                    && isset($context['attempted_at']))
            );

        $this->get(route('proposal.file.show', $proposal))
            ->assertUnauthorized();
    }

    public function test_legacy_public_proposal_and_attachment_files_can_be_moved_to_private_storage(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $owner = $this->createUser('Dosen Pengusul');
        $proposalPath = 'legacy/old-proposal.pdf';
        $attachmentPath = 'lampiran/old-attachment.pdf';
        Storage::disk('public')->put($proposalPath, "%PDF-1.4\nLegacy proposal");
        Storage::disk('public')->put($attachmentPath, "%PDF-1.4\nLegacy attachment");

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'status_progress' => 1,
            'file_proposal' => $proposalPath,
        ]);
        $document = $proposal->lampiran()->create([
            'kategori' => 'dokumen',
            'judul' => 'Lampiran Lama',
            'file_path' => $attachmentPath,
        ]);

        $this->artisan('proposal:protect-files', ['--apply' => true])
            ->assertExitCode(0);

        $proposal->refresh();
        $document->refresh();
        $this->assertNotSame($proposalPath, $proposal->file_proposal);
        $this->assertSame('old-proposal.pdf', $proposal->file_proposal_original_name);
        $this->assertGreaterThan(0, $proposal->file_proposal_size);
        $this->assertNotSame($attachmentPath, $document->file_path);
        Storage::disk('local')->assertExists($proposal->file_proposal);
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($proposalPath);
        Storage::disk('public')->assertMissing($attachmentPath);
    }

    private function createProposal(): array
    {
        $owner = $this->createUser('Dosen Pengusul');
        $path = 'proposal_files/proposal.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\nProposal");

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'status_progress' => 1,
            'file_proposal' => $path,
            'file_proposal_original_name' => 'Proposal.pdf',
            'file_proposal_mime_type' => 'application/pdf',
        ]);

        return [$owner, $proposal];
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'role' => $role,
        ]);
    }
}
