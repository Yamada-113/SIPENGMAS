<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\Skala;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundedProposalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_returns_only_funded_proposals_with_passed_administrative_verification(): void
    {
        $owner = $this->createUser();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        $skema = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Program Internal',
            'nama' => 'Program Internal',
            'is_active' => true,
        ]);

        $funded = $this->createProposal($owner, $skema, 'Didanai', 4, 'lulus');
        $notFunded = $this->createProposal($owner, $skema, 'Tidak Didanai', 99, 'lulus');
        $inProgress = $this->createProposal($owner, $skema, null, 1, null);
        $invalidFunded = $this->createProposal($owner, $skema, 'Didanai', 4, 'revisi');

        $this->actingAs($owner)
            ->getJson(route('api.penerima_hibah.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $funded->id)
            ->assertJsonPath('data.0.nama_ketua', $owner->name)
            ->assertJsonPath('data.0.judul', 'Judul proposal '.$funded->id)
            ->assertJsonPath('data.0.skema', 'Program Internal')
            ->assertJsonMissing(['id' => $notFunded->id])
            ->assertJsonMissing(['id' => $inProgress->id])
            ->assertJsonMissing(['id' => $invalidFunded->id]);
    }

    public function test_per_page_is_validated(): void
    {
        $this->actingAs($this->createUser())
            ->getJson(route('api.penerima_hibah.index', ['per_page' => 101]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_guest_cannot_read_the_funded_proposal_api(): void
    {
        $this->getJson(route('api.penerima_hibah.index'))
            ->assertUnauthorized();
    }

    private function createProposal(
        User $owner,
        Skema $skema,
        ?string $decision,
        int $progress,
        ?string $verificationResult
    ): Proposal {
        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => $skema->id,
            'status_progress' => $progress,
            'status_keputusan' => $decision,
        ]);
        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => 'Judul proposal '.$proposal->id,
            'abstrak' => 'Abstrak.',
            'keyword' => 'pengabdian',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Pendidikan',
        ]);

        if ($verificationResult !== null) {
            $proposal->verificationChecklist()->create([
                'checklist_items' => [],
                'hasil' => $verificationResult,
                'verified_by' => $owner->id,
            ]);
        }

        return $proposal;
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Ketua Pengusul',
            'role' => 'Dosen Pengusul',
        ]);
    }
}
