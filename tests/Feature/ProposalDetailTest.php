<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Deadline;
use App\Models\EvaluationChecklist;
use App\Models\Proposal;
use App\Models\ProposalCoreAtribut;
use App\Models\ProposalCoreBiaya;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProposalDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_the_centralized_proposal_detail(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('proposal.judul', 'Kegiatan Terpusat')
            ->assertJsonPath('proposal.kategori', 'Pengabdian')
            ->assertJsonPath('status.label', 'Didanai')
            ->assertJsonPath('pengusul.nama', 'Ketua Pengusul')
            ->assertJsonPath('anggota.dosen.0.nidn', '112233')
            ->assertJsonPath('anggota.mahasiswa.0.npm', 'MHS001')
            ->assertJsonPath('penanggung_jawab.nama', 'PJ Kegiatan')
            ->assertJsonPath('biaya.total_dana', 5000000)
            ->assertJsonPath('berkas.proposal.nama', 'proposal.pdf')
            ->assertJsonPath('berkas.lampiran.0.judul', 'Perjanjian Mitra')
            ->assertJsonPath('kontrak.nomor', '001/KONTRAK/2026')
            ->assertJsonPath('kontrak.tanggal_kontrak', '2026-01-15')
            ->assertJsonPath('kontrak.nama_berkas', 'kontrak.pdf');
    }

    public function test_detail_returns_protected_download_links_without_raw_paths(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();
        $document = $proposal->lampiran()->firstOrFail();

        $response = $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('berkas.proposal.url_unduh', route('proposal.file.show', $proposal))
            ->assertJsonPath(
                'berkas.lampiran.0.url_unduh',
                route('proposal.attachment.show', [$proposal, $document])
            )
            ->assertJsonPath('kontrak.url_unduh', route('proposal.contract.show', $proposal));

        $this->assertStringNotContainsString('proposal_files/proposal.pdf', $response->getContent());
        $this->assertStringNotContainsString('contracts/', $response->getContent());
    }

    public function test_centralized_detail_lists_activity_document_with_a_protected_download_link(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();
        $document = $proposal->activityDocuments()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'foto-kegiatan.jpg',
            'file_path' => "activity-documents/{$proposal->id}/foto-kegiatan.jpg",
            'file_size' => 2048,
            'mime_type' => 'image/jpeg',
        ]);
        Storage::disk('local')->put($document->file_path, 'image-data');

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('berkas.dokumentasi_kegiatan.0.nama', 'foto-kegiatan.jpg')
            ->assertJsonPath(
                'berkas.dokumentasi_kegiatan.0.url_unduh',
                route('dosen.proposal.activity_documents.download', [$proposal, $document])
            );
    }

    public function test_approved_dosen_member_can_view_the_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $member = $this->createUser('Dosen', 'Anggota Disetujui', ['nidn' => '112233']);

        $this->actingAs($member)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk();
    }

    public function test_unapproved_dosen_member_cannot_view_the_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $pendingMember = $this->createUser('Dosen', 'Anggota Pending', ['nidn' => '445566']);

        $this->actingAs($pendingMember)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertForbidden();
    }

    public function test_mahasiswa_member_can_view_the_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $student = $this->createUser('Mahasiswa', 'Anggota Mahasiswa', ['username' => 'MHS001']);

        $this->actingAs($student)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk();
    }

    public function test_active_penanggung_jawab_can_view_the_detail(): void
    {
        Storage::fake('local');
        [, $proposal, $penanggungJawab] = $this->createCompleteProposal();

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk();
    }

    public function test_penanggung_jawab_not_assigned_to_the_proposal_cannot_view_the_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $otherPenanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Lain');

        $this->actingAs($otherPenanggungJawab)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertForbidden();
    }

    public function test_admin_can_view_the_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk();
    }

    public function test_other_pengusul_cannot_view_the_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $otherUser = $this->createUser('Dosen Pengusul', 'Pengusul Lain');

        $this->actingAs($otherUser)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertForbidden();
    }

    public function test_guest_is_unauthorized_for_the_detail_endpoint(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();

        $this->getJson(route('api.proposal.detail.show', $proposal))
            ->assertUnauthorized();
    }

    public function test_missing_proposal_returns_not_found(): void
    {
        $user = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($user)
            ->getJson(route('api.proposal.detail.show', 999999))
            ->assertNotFound();
    }

    public function test_approved_member_can_download_the_proposal_and_attachments(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $member = $this->createUser('Dosen', 'Anggota Disetujui', ['nidn' => '112233']);
        $document = $proposal->lampiran()->firstOrFail();

        $this->actingAs($member)
            ->get(route('proposal.file.show', $proposal))
            ->assertOk();

        $this->actingAs($member)
            ->get(route('proposal.attachment.show', [$proposal, $document]))
            ->assertOk();
    }

    public function test_authorized_users_can_download_the_contract_file(): void
    {
        Storage::fake('local');
        [$owner, $proposal, $penanggungJawab] = $this->createCompleteProposal();
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $member = $this->createUser('Dosen', 'Anggota Disetujui', ['nidn' => '112233']);

        foreach ([$owner, $penanggungJawab, $admin, $member] as $user) {
            $this->actingAs($user)
                ->get(route('proposal.contract.show', $proposal))
                ->assertOk()
                ->assertHeader('Content-Disposition');
        }
    }

    public function test_other_user_cannot_download_the_contract_file(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $otherUser = $this->createUser('Dosen Pengusul', 'Pengusul Lain');

        $this->actingAs($otherUser)
            ->get(route('proposal.contract.show', $proposal))
            ->assertForbidden();
    }

    public function test_penanggung_jawab_not_assigned_to_the_proposal_cannot_download_the_contract(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $otherPenanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Lain');

        $this->actingAs($otherPenanggungJawab)
            ->get(route('proposal.contract.show', $proposal))
            ->assertForbidden();
    }

    public function test_owner_can_view_contract_detail(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();
        $contract = $proposal->contract()->firstOrFail();

        $this->actingAs($owner)
            ->getJson(route('api.proposal.contract.show', $proposal))
            ->assertOk()
            ->assertJsonPath('proposal.judul', 'Kegiatan Terpusat')
            ->assertJsonPath('kontrak.nomor', '001/KONTRAK/2026')
            ->assertJsonPath('kontrak.tanggal_kontrak', '2026-01-15')
            ->assertJsonPath('kontrak.tanggal_unggah', $contract->created_at->toJSON())
            ->assertJsonPath('kontrak.nama_berkas', 'kontrak.pdf')
            ->assertJsonPath('kontrak.ukuran_byte', 2048)
            ->assertJsonPath('kontrak.mime', 'application/pdf')
            ->assertJsonPath('kontrak.pengunggah.nama', 'Ketua Pengusul')
            ->assertJsonPath('kontrak.url_unduh', route('proposal.contract.show', $proposal));
    }

    public function test_owner_can_see_contract_fields_on_the_proposal_detail_page(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();

        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Dokumen Kontrak')
            ->assertSee('Nomor Kontrak')
            ->assertSee('001/KONTRAK/2026')
            ->assertSee('Tanggal Kontrak')
            ->assertSee('15 Jan 2026')
            ->assertSee('Tanggal Unggah')
            ->assertSee('Nama Berkas')
            ->assertSee('kontrak.pdf')
            ->assertSee('Unduh Kontrak')
            ->assertSee(route('proposal.contract.show', $proposal), false);
    }

    public function test_proposal_detail_shows_activity_evidence_and_report_deadlines(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();
        $proposal->update(['video_url' => 'https://drive.google.com/file/d/video-uji/view']);
        $proposal->activityDocuments()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'dokumentasi-uji.jpg',
            'file_path' => "activity-documents/{$proposal->id}/dokumentasi-uji.jpg",
            'file_size' => 2048,
            'mime_type' => 'image/jpeg',
        ]);
        $proposal->assignmentLetter()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'surat-tugas-uji.pdf',
            'file_path' => "assignment-letters/{$proposal->id}/surat-tugas-uji.pdf",
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);
        $proposal->mediaLinks()->create(['url' => 'https://www.kompas.com/berita-uji']);
        Deadline::create([
            'type' => Deadline::TYPE_PROGRESS_REPORT,
            'deadline_date' => '2026-07-10',
            'set_by' => $owner->id,
        ]);
        Deadline::create([
            'type' => Deadline::TYPE_FINAL_REPORT,
            'deadline_date' => '2026-08-10',
            'set_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Bukti Surat Tugas')
            ->assertSee('surat-tugas-uji.pdf')
            ->assertSee('Dokumentasi Kegiatan')
            ->assertSee('dokumentasi-uji.jpg')
            ->assertSee('Video Kegiatan')
            ->assertSee('https://drive.google.com/file/d/video-uji/view')
            ->assertSee('https://www.kompas.com/berita-uji')
            ->assertSee('10 Jul 2026')
            ->assertSee('10 Aug 2026');
    }

    public function test_authorized_proposal_detail_shows_evaluation_percentage_and_empty_state(): void
    {
        Storage::fake('local');
        [$owner, $proposal, $penanggungJawab] = $this->createCompleteProposal();

        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Belum dievaluasi')
            ->assertSee('0%', false);

        $items = array_fill_keys(array_keys(config('sipengmas.evaluation_checklist_items')), 'sesuai');
        $firstKey = array_key_first($items);
        $items[$firstKey] = 'tidak_sesuai';
        EvaluationChecklist::create([
            'proposal_id' => $proposal->id,
            'evaluator_id' => $penanggungJawab->id,
            'checklist_items' => $items,
            'catatan' => 'Perlu diperbaiki.',
        ]);

        $expectedPercentage = (int) round((count($items) - 1) / count($items) * 100);
        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee("{$expectedPercentage}%")
            ->assertSee('Perlu tindak lanjut: 1 butir')
            ->assertSee('Perlu diperbaiki.');
    }

    public function test_ordinary_member_does_not_see_evaluation_results(): void
    {
        Storage::fake('local');
        [, $proposal, $penanggungJawab] = $this->createCompleteProposal();
        $member = $this->createUser('Dosen', 'Anggota Disetujui', ['nidn' => '112233']);
        EvaluationChecklist::create([
            'proposal_id' => $proposal->id,
            'evaluator_id' => $penanggungJawab->id,
            'checklist_items' => array_fill_keys(
                array_keys(config('sipengmas.evaluation_checklist_items')),
                'sesuai'
            ),
            'catatan' => 'Catatan rahasia evaluasi.',
        ]);

        $this->actingAs($member)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertDontSee('Hasil Evaluasi')
            ->assertDontSee('Catatan rahasia evaluasi.');
    }

    public function test_active_penanggung_jawab_and_admin_can_see_evaluation_results(): void
    {
        Storage::fake('local');
        [, $proposal, $penanggungJawab] = $this->createCompleteProposal();
        EvaluationChecklist::create([
            'proposal_id' => $proposal->id,
            'evaluator_id' => $penanggungJawab->id,
            'checklist_items' => array_fill_keys(
                array_keys(config('sipengmas.evaluation_checklist_items')),
                'sesuai'
            ),
            'catatan' => 'Evaluasi dapat dilihat pihak berhak.',
        ]);
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        foreach ([$penanggungJawab, $admin] as $user) {
            $this->actingAs($user)
                ->get(route('dosen.detail_proposal', $proposal))
                ->assertOk()
                ->assertSee('Hasil Evaluasi')
                ->assertSee('Evaluasi dapat dilihat pihak berhak.');
        }
    }

    public function test_unrelated_user_is_forbidden_from_the_proposal_detail_page(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();
        $otherUser = $this->createUser('Dosen Pengusul', 'Pengusul Lain');

        $this->actingAs($otherUser)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertForbidden();
    }

    public function test_owner_sees_assignment_letter_and_output_forms_after_a_progress_report_exists(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();
        $proposal->progressReports()->create([
            'uploaded_by' => $owner->id,
            'original_name' => 'laporan-kemajuan.pdf',
            'file_path' => "progress-reports/{$proposal->id}/laporan-kemajuan.pdf",
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);

        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Bukti Surat Tugas')
            ->assertSee('Unggah Surat Tugas PDF')
            ->assertSee('Luaran Manuskrip')
            ->assertSee('Judul Manuskrip')
            ->assertSee('Status Naskah')
            ->assertSee('Luaran Paten')
            ->assertSee('Judul Paten atau Paten Sederhana')
            ->assertSee('Nomor Pendaftaran')
            ->assertSee('Tambah Tautan');
    }

    public function test_authorized_users_can_view_contract_detail(): void
    {
        Storage::fake('local');
        [, $proposal, $penanggungJawab] = $this->createCompleteProposal();
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        $member = $this->createUser('Dosen', 'Anggota Disetujui', ['nidn' => '112233']);

        foreach ([$penanggungJawab, $admin, $member] as $user) {
            $this->actingAs($user)
                ->getJson(route('api.proposal.contract.show', $proposal))
                ->assertOk();
        }
    }

    public function test_unauthorized_users_cannot_view_contract_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();

        $users = [
            $this->createUser('Dosen', 'Anggota Pending', ['nidn' => '445566']),
            $this->createUser('Dosen Penanggung Jawab', 'PJ Lain'),
            $this->createUser('Dosen Pengusul', 'Pengusul Lain'),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)
                ->getJson(route('api.proposal.contract.show', $proposal))
                ->assertForbidden();
        }
    }

    public function test_guest_is_unauthorized_for_contract_detail(): void
    {
        Storage::fake('local');
        [, $proposal] = $this->createCompleteProposal();

        $this->getJson(route('api.proposal.contract.show', $proposal))
            ->assertUnauthorized();
    }

    public function test_contract_detail_returns_not_found_when_contract_is_missing(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();
        $proposal->contract()->delete();

        $this->actingAs($owner)
            ->getJson(route('api.proposal.contract.show', $proposal))
            ->assertNotFound();
    }

    public function test_contract_detail_does_not_expose_the_storage_path(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();

        $response = $this->actingAs($owner)
            ->getJson(route('api.proposal.contract.show', $proposal))
            ->assertOk();

        $this->assertStringNotContainsString('contracts/', $response->getContent());
        $this->assertStringNotContainsString('file_path', $response->getContent());
    }

    public function test_detail_returns_media_links_in_saved_order(): void
    {
        Storage::fake('local');
        [$owner, $proposal] = $this->createCompleteProposal();

        $proposal->mediaLinks()->create(['url' => 'https://www.kompas.com/berita-1']);
        $proposal->mediaLinks()->create(['url' => 'https://news.detik.com/berita-2']);
        $proposal->mediaLinks()->create(['url' => 'https://www.antaranews.com/berita-3']);

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonCount(3, 'media_links')
            ->assertJsonPath('media_links.0.url', 'https://www.kompas.com/berita-1')
            ->assertJsonPath('media_links.1.url', 'https://news.detik.com/berita-2')
            ->assertJsonPath('media_links.2.url', 'https://www.antaranews.com/berita-3');
    }

    private function createCompleteProposal(): array
    {
        $owner = $this->createUser('Dosen Pengusul', 'Ketua Pengusul', [
            'nidn' => '998877',
            'prodi' => 'Teknik Informatika',
            'fakultas' => 'Teknologi Informasi',
        ]);
        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Kegiatan', [
            'nidn' => '776655',
        ]);

        $proposalPath = 'proposal_files/proposal.pdf';
        $contractPath = 'contracts/1/kontrak.pdf';
        $attachmentPath = 'lampiran/perjanjian.pdf';
        Storage::disk('local')->put($proposalPath, "%PDF-1.4\nProposal");
        Storage::disk('local')->put($contractPath, "%PDF-1.4\nKontrak");
        Storage::disk('local')->put($attachmentPath, "%PDF-1.4\nPerjanjian");

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'penanggung_jawab_id' => $penanggungJawab->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Pengabdian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
            'file_proposal' => $proposalPath,
            'file_proposal_original_name' => 'proposal.pdf',
            'file_proposal_size' => 1024,
            'file_proposal_mime_type' => 'application/pdf',
        ]);

        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => 'Kegiatan Terpusat',
            'abstrak' => 'Abstrak kegiatan.',
            'keyword' => 'kegiatan',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Umum',
        ]);

        ProposalCoreAtribut::create([
            'proposal_id' => $proposal->id,
            'rumpun_ilmu' => 'Teknologi',
            'nama_institusi_mitra' => 'Mitra Desa',
            'penanggung_jawab_mitra' => 'Kepala Desa',
            'alamat_mitra' => 'Jl. Desa',
        ]);

        ProposalCoreBiaya::create([
            'proposal_id' => $proposal->id,
            'honor_output' => 1000000,
            'belanja_non_operasional' => 2000000,
            'transportasi' => 1000000,
            'lain_lain' => 1000000,
            'jumlah_tendik' => 1,
            'jumlah_mahasiswa' => 2,
        ]);

        $proposal->anggotaDosen()->create([
            'nidn' => '112233',
            'nama' => 'Anggota Disetujui',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);

        $proposal->anggotaDosen()->create([
            'nidn' => '445566',
            'nama' => 'Anggota Pending',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 0,
        ]);

        $proposal->anggotaMahasiswa()->create([
            'npm' => 'MHS001',
            'nama' => 'Anggota Mahasiswa',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
        ]);

        $proposal->lampiran()->create([
            'kategori' => 'dokumen',
            'judul' => 'Perjanjian Mitra',
            'file_path' => $attachmentPath,
        ]);

        Contract::create([
            'proposal_id' => $proposal->id,
            'contract_number' => '001/KONTRAK/2026',
            'contract_date' => '2026-01-15',
            'file_path' => $contractPath,
            'original_name' => 'kontrak.pdf',
            'file_size' => 2048,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $owner->id,
        ]);

        return [$owner, $proposal->fresh(), $penanggungJawab];
    }

    private function createUser(string $role, string $name, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $name,
            'role' => $role,
        ], $attributes));
    }
}
