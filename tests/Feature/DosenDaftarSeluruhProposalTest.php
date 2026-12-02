<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalCoreAnggotaDosen;
use App\Models\ProposalCoreAnggotaMahasiswa;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenDaftarSeluruhProposalTest extends TestCase
{
    use RefreshDatabase;

    public function test_penanggung_jawab_can_list_all_proposals_without_substance_file_data(): void
    {
        $penanggungJawab = User::create([
            'name' => 'Penanggung Jawab',
            'role' => 'Dosen Penanggung Jawab',
        ]);
        $pengusul = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);
        $proposal = Proposal::create([
            'user_id' => $pengusul->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'status_progress' => 1,
            'file_proposal' => 'proposal_files/substansi.pdf',
            'feedback' => 'Catatan internal',
        ]);
        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => 'Judul Proposal',
            'abstrak' => 'Isi substansi',
            'keyword' => 'riset',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Pendidikan',
            'jenis_kegiatan_nama' => 'Pemberdayaan',
        ]);
        ProposalCoreAnggotaDosen::create([
            'proposal_id' => $proposal->id,
            'nidn' => '1234567890',
            'nama' => 'Anggota Dosen',
            'fakultas' => 'Fakultas A',
            'prodi' => 'Prodi A',
            'peran' => 'Anggota',
        ]);
        ProposalCoreAnggotaMahasiswa::create([
            'proposal_id' => $proposal->id,
            'npm' => '20260001',
            'nama' => 'Anggota Mahasiswa',
            'prodi' => 'Prodi A',
            'peran' => 'Anggota',
        ]);

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.penanggung_jawab.proposals.index'))
            ->assertOk()
            ->assertJsonPath('data.0.judul', 'Judul Proposal')
            ->assertJsonPath('data.0.pengusul', 'Dosen Pengusul')
            ->assertJsonPath('data.0.jenis_kegiatan', 'Pemberdayaan')
            ->assertJsonPath('data.0.skala', 'Prodi')
            ->assertJsonPath('data.0.status.kode', 1)
            ->assertJsonPath('data.0.anggota.0.nama', 'Anggota Dosen')
            ->assertJsonPath('data.0.anggota.1.nama', 'Anggota Mahasiswa')
            ->assertJsonMissingPath('data.0.file_proposal')
            ->assertJsonMissingPath('data.0.feedback')
            ->assertJsonMissingPath('data.0.abstrak')
            ->assertDontSee('substansi.pdf')
            ->assertDontSee('Isi substansi');
    }

    public function test_regular_proposer_cannot_access_the_all_proposals_endpoint(): void
    {
        $pengusul = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($pengusul)
            ->getJson(route('api.penanggung_jawab.proposals.index'))
            ->assertForbidden();
    }

    public function test_per_page_must_be_within_the_supported_range(): void
    {
        $penanggungJawab = User::create([
            'name' => 'Penanggung Jawab',
            'role' => 'Dosen Penanggung Jawab',
        ]);

        $this->actingAs($penanggungJawab)
            ->getJson(route('api.penanggung_jawab.proposals.index', ['per_page' => 101]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }
}
