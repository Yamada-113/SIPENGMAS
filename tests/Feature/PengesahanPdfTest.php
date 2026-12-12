<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\Skala;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengesahanPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_proposal_owner_can_download_the_signature_sheet(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $this->createUser('Wakil Dekan Penelitian');
        $proposal = $this->createProposal($owner);

        $this->actingAs($owner)
            ->get(route('dosen.proposal.export_pdf', $proposal))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload();
    }

    public function test_active_penanggung_jawab_can_download_the_signature_sheet(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab');
        $this->createUser('Wakil Dekan Penelitian');
        $proposal = $this->createProposal($owner, [
            'penanggung_jawab_id' => $penanggungJawab->id,
        ]);

        $this->actingAs($penanggungJawab)
            ->get(route('dosen.proposal.export_pdf', $proposal))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload();
    }

    public function test_admin_and_wakil_dekan_can_download_the_signature_sheet(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $this->createUser('Wakil Dekan Penelitian');
        $proposal = $this->createProposal($owner);

        foreach (['Admin', 'Wakil Dekan 3', 'Wakil Dekan Penelitian'] as $role) {
            $this->actingAs($this->createUser($role))
                ->get(route('dosen.proposal.export_pdf', $proposal))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertDownload();
        }
    }

    public function test_unrelated_dosen_and_proposal_member_get_forbidden(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal($owner);

        $unrelatedDosen = $this->createUser('Dosen Pengusul');
        $proposalMember = $this->createUser('Dosen Pengusul', [
            'nidn' => '1122334455',
        ]);

        foreach ([$unrelatedDosen, $proposalMember] as $user) {
            $this->actingAs($user)
                ->get(route('dosen.proposal.export_pdf', $proposal))
                ->assertForbidden();
        }
    }

    public function test_proposal_that_is_not_funded_is_rejected_with_an_error_message(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal($owner, [
            'status_progress' => 3,
            'status_keputusan' => null,
        ]);

        $this->actingAs($owner)
            ->get(route('dosen.proposal.export_pdf', $proposal))
            ->assertStatus(422)
            ->assertSee('Lembar pengesahan hanya dapat dibuat untuk proposal berstatus Didanai');
    }

    public function test_proposal_with_incomplete_data_is_rejected_with_an_error_message(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal($owner, withFinancialData: false);

        $this->actingAs($owner)
            ->get(route('dosen.proposal.export_pdf', $proposal))
            ->assertStatus(422)
            ->assertSee('Lembar pengesahan hanya dapat dibuat untuk proposal berstatus Didanai');
    }

    public function test_signature_sheet_view_contains_skema_members_and_budget(): void
    {
        $owner = $this->createUser('Dosen Pengusul', [
            'nidn' => '0011223344',
            'prodi' => 'Teknik Informatika',
            'jabatan_fungsional' => 'Lektor',
        ]);
        $penandaTangan = $this->createUser('Wakil Dekan Penelitian', [
            'name' => 'Dr. Wakil Dekan Penelitian',
            'nidn' => '5566778899',
        ]);
        $proposal = $this->createProposal($owner);
        $proposal->load([
            'identitas',
            'biaya',
            'atribut',
            'skemaRef',
            'user',
            'pengesahan',
            'anggotaDosen',
            'anggotaMahasiswa',
        ]);

        $html = view('dosen.dosen_unduh_pengesahan', [
            'p' => $proposal,
            'ketua' => (object) [
                'nama' => $proposal->user->name,
                'nidn' => $proposal->user->nidn,
                'prodi' => $proposal->user->prodi,
                'jabatan_fungsional' => $proposal->user->jabatan_fungsional,
            ],
            'dosen' => $proposal->anggotaDosen,
            'mahasiswa' => $proposal->anggotaMahasiswa,
            'penandaTangan' => $penandaTangan,
        ])->render();

        $this->assertStringContainsString('PENELITIAN', $html);
        $this->assertStringContainsString('Skema Penelitian Prodi', $html);
        $this->assertStringContainsString('Anggota Satu', $html);
        $this->assertStringContainsString('Mahasiswa Satu', $html);
        $this->assertStringContainsString('Rp 2.000.000', $html);
        $this->assertStringContainsString('Nama Mengetahui', $html);
        $this->assertStringContainsString('Dr. Wakil Dekan Penelitian', $html);
        $this->assertStringContainsString('NIP/LIK. 5566778899', $html);
        $this->assertStringNotContainsString('Nama Menyetujui', $html);
    }

    public function test_signature_sheet_is_rejected_when_no_active_wakil_dekan_exists(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal($owner);

        $this->actingAs($owner)
            ->get(route('dosen.proposal.export_pdf', $proposal))
            ->assertStatus(422)
            ->assertSee('belum ada akun Wakil Dekan aktif untuk jalur Penelitian');
    }

    public function test_wakil_dekan_3_is_used_when_no_penelitian_account_exists(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal($owner);
        $wakilDekan3 = $this->createUser('Wakil Dekan 3', [
            'name' => 'Wakil Dekan Tiga',
            'nidn' => '6677889900',
        ]);

        $this->assertSame($wakilDekan3->id, User::wakilDekanAktif('Penelitian')->id);

        $this->actingAs($owner)
            ->get(route('dosen.proposal.export_pdf', $proposal))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload();
    }

    public function test_wakil_dekan_penelitian_is_preferred_over_the_merged_account(): void
    {
        $wakilDekan3 = $this->createUser('Wakil Dekan 3');
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian');

        $this->assertSame($wakilDekanPenelitian->id, User::wakilDekanAktif('Penelitian')->id);
        $this->assertSame($wakilDekan3->id, User::wakilDekanAktif('Pengabdian')->id);
    }

    private function createProposal(
        User $owner,
        array $overrides = [],
        bool $withFinancialData = true
    ): Proposal {
        $skala = Skala::create(['nama' => 'Prodi']);
        $skema = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Teknik Informatika',
            'nama' => 'Skema Penelitian Prodi',
            'is_active' => true,
        ]);

        $proposal = Proposal::create(array_merge([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => $skema->id,
            'kategori' => 'Penelitian',
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ], $overrides));

        $proposal->pengesahan()->create([
            'kota' => 'Jakarta',
            'jabatan_mengetahui' => 'Dekan',
            'nama_mengetahui' => 'Nama Mengetahui',
            'nip_mengetahui' => '1001',
            'jabatan_menyetujui' => 'Wakil Dekan 3',
            'nama_menyetujui' => 'Nama Menyetujui',
            'nip_menyetujui' => '1002',
        ]);

        $proposal->identitas()->create([
            'judul' => 'Pelatihan Literasi Digital',
            'abstrak' => 'Abstrak proposal.',
            'keyword' => 'literasi',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Pendidikan',
        ]);

        if ($withFinancialData) {
            $proposal->biaya()->create([
                'honor_output' => 1000000,
                'belanja_non_operasional' => 500000,
                'transportasi' => 250000,
                'lain_lain' => 250000,
                'jumlah_tendik' => 2,
                'jumlah_mahasiswa' => 1,
            ]);
        }

        $proposal->anggotaDosen()->create([
            'nidn' => '1122334455',
            'nama' => 'Anggota Satu',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);

        $proposal->anggotaMahasiswa()->create([
            'npm' => '20260001',
            'nama' => 'Mahasiswa Satu',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
        ]);

        return $proposal;
    }

    private function createUser(string $role, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $role,
            'role' => $role,
        ], $attributes));
    }
}
