<?php

namespace Tests\Feature;

use App\Models\EvaluationChecklist;
use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalEvaluationDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_penanggung_jawab_and_admin_can_see_evaluation_summary(): void
    {
        [$owner, $proposal, $penanggungJawab] = $this->createProposal();
        $this->saveEvaluation($penanggungJawab, $proposal, [
            'kelengkapan_luaran' => 'tidak_sesuai',
        ]);
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        foreach ([$owner, $penanggungJawab, $admin] as $user) {
            $response = $this->actingAs($user)
                ->getJson(route('api.proposal.detail.show', $proposal))
                ->assertOk()
                ->assertJsonPath('evaluasi.sudah_dievaluasi', true)
                ->assertJsonPath('evaluasi.keterangan', 'Sudah dievaluasi')
                ->assertJsonPath('evaluasi.persentase', 80)
                ->assertJsonPath('evaluasi.ringkasan.total', 5)
                ->assertJsonPath('evaluasi.ringkasan.terisi', 5)
                ->assertJsonPath('evaluasi.ringkasan.sesuai', 4)
                ->assertJsonPath('evaluasi.ringkasan.tidak_sesuai', 1)
                ->assertJsonPath('evaluasi.evaluator.id', $penanggungJawab->id)
                ->assertJsonPath('evaluasi.evaluator.nama', 'PJ Kegiatan')
                ->assertJsonPath('evaluasi.catatan', 'Catatan evaluasi.');

            $this->assertNotNull($response->json('evaluasi.dievaluasi_pada'));
        }
    }

    public function test_proposal_without_evaluation_shows_belum_dievaluasi(): void
    {
        [$owner, $proposal] = $this->createProposal();

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('evaluasi.sudah_dievaluasi', false)
            ->assertJsonPath('evaluasi.keterangan', 'Belum dievaluasi')
            ->assertJsonPath('evaluasi.persentase', 0)
            ->assertJsonPath('evaluasi.ringkasan.total', 5)
            ->assertJsonPath('evaluasi.ringkasan.terisi', 0)
            ->assertJsonPath('evaluasi.ringkasan.sesuai', 0)
            ->assertJsonPath('evaluasi.ringkasan.tidak_sesuai', 0)
            ->assertJsonPath('evaluasi.evaluator', null)
            ->assertJsonPath('evaluasi.catatan', null)
            ->assertJsonPath('evaluasi.dievaluasi_pada', null);
    }

    public function test_approved_dosen_member_can_open_detail_but_evaluation_is_hidden(): void
    {
        [, $proposal, $penanggungJawab] = $this->createProposal();
        $this->saveEvaluation($penanggungJawab, $proposal);
        $member = $this->createUser('Dosen', 'Anggota Disetujui', ['nidn' => '112233']);

        $response = $this->actingAs($member)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk();

        $this->assertArrayNotHasKey('evaluasi', $response->json());
    }

    public function test_mahasiswa_member_can_open_detail_but_evaluation_is_hidden(): void
    {
        [, $proposal, $penanggungJawab] = $this->createProposal();
        $this->saveEvaluation($penanggungJawab, $proposal);
        $student = $this->createUser('Mahasiswa', 'Anggota Mahasiswa', ['username' => 'MHS001']);

        $response = $this->actingAs($student)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk();

        $this->assertArrayNotHasKey('evaluasi', $response->json());
    }

    public function test_other_user_cannot_view_proposal_detail(): void
    {
        [, $proposal] = $this->createProposal();
        $other = $this->createUser('Dosen Pengusul', 'Pengusul Lain');

        $this->actingAs($other)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertForbidden();
    }

    public function test_evaluation_from_previous_penanggung_jawab_is_not_shown(): void
    {
        [$owner, $proposal, $previousPenanggungJawab] = $this->createProposal();
        $this->saveEvaluation($previousPenanggungJawab, $proposal);

        $newPenanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Baru');
        $proposal->update(['penanggung_jawab_id' => $newPenanggungJawab->id]);

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('evaluasi.sudah_dievaluasi', false)
            ->assertJsonPath('evaluasi.keterangan', 'Belum dievaluasi')
            ->assertJsonPath('evaluasi.persentase', 0);

        $this->saveEvaluation($newPenanggungJawab, $proposal, [
            'kelengkapan_luaran' => 'tidak_sesuai',
            'manfaat_sasaran' => 'tidak_sesuai',
        ]);

        $this->actingAs($owner)
            ->getJson(route('api.proposal.detail.show', $proposal))
            ->assertOk()
            ->assertJsonPath('evaluasi.sudah_dievaluasi', true)
            ->assertJsonPath('evaluasi.persentase', 60)
            ->assertJsonPath('evaluasi.evaluator.id', $newPenanggungJawab->id)
            ->assertJsonPath('evaluasi.evaluator.nama', 'PJ Baru');
    }

    private function saveEvaluation(User $evaluator, Proposal $proposal, array $overrides = []): EvaluationChecklist
    {
        $items = [];

        foreach (array_keys(config('sipengmas.evaluation_checklist_items')) as $key) {
            $items[$key] = 'sesuai';
        }

        return EvaluationChecklist::create([
            'proposal_id' => $proposal->id,
            'evaluator_id' => $evaluator->id,
            'checklist_items' => array_merge($items, $overrides),
            'catatan' => 'Catatan evaluasi.',
        ]);
    }

    private function createProposal(): array
    {
        $owner = $this->createUser('Dosen Pengusul', 'Ketua Pengusul');
        $penanggungJawab = $this->createUser('Dosen Penanggung Jawab', 'PJ Kegiatan');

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

        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => 'Kegiatan Evaluasi Detail',
            'abstrak' => 'Abstrak kegiatan.',
            'keyword' => 'kegiatan',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Umum',
        ]);

        $proposal->anggotaDosen()->create([
            'nidn' => '112233',
            'nama' => 'Anggota Disetujui',
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);

        $proposal->anggotaMahasiswa()->create([
            'npm' => 'MHS001',
            'nama' => 'Anggota Mahasiswa',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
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
