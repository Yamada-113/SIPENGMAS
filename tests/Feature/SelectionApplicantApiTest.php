<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\Skala;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectionApplicantApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_returns_only_proposals_in_selection_stage(): void
    {
        [$owner, $skema] = $this->createOwnerAndSkema();

        $waitingVerification = $this->createProposal($owner, $skema, 1);
        $passedAdministration = $this->createProposal($owner, $skema, 1, 'lulus');
        $waitingCenter = $this->createProposal($owner, $skema, 2, 'lulus');
        $waitingRector = $this->createProposal($owner, $skema, 3, 'lulus');
        $draft = $this->createProposal($owner, $skema, 0);
        $funded = $this->createProposal($owner, $skema, 4, 'lulus', 'Didanai');
        $rejected = $this->createProposal($owner, $skema, 99, 'lulus', 'Tidak Didanai');

        $this->actingAs($owner)
            ->getJson(route('api.pengusul_seleksi.index'))
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonMissing(['id' => $draft->id])
            ->assertJsonMissing(['id' => $funded->id])
            ->assertJsonMissing(['id' => $rejected->id])
            ->assertJsonFragment(['id' => $waitingVerification->id])
            ->assertJsonFragment(['id' => $passedAdministration->id])
            ->assertJsonFragment(['id' => $waitingCenter->id])
            ->assertJsonFragment(['id' => $waitingRector->id]);
    }

    public function test_proposal_that_has_not_passed_administration_is_hidden(): void
    {
        [$owner, $skema] = $this->createOwnerAndSkema();

        $revision = $this->createProposal($owner, $skema, 1, 'revisi');

        $this->actingAs($owner)
            ->getJson(route('api.pengusul_seleksi.index'))
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonMissing(['id' => $revision->id]);
    }

    public function test_status_label_is_clear_for_each_selection_step(): void
    {
        [$owner, $skema] = $this->createOwnerAndSkema();

        $this->createProposal($owner, $skema, 1);
        $this->createProposal($owner, $skema, 1, 'lulus');

        $this->actingAs($owner)
            ->getJson(route('api.pengusul_seleksi.index'))
            ->assertOk()
            ->assertJsonPath('data.0.status', 'Menunggu Penetapan Status Seleksi')
            ->assertJsonPath('data.1.status', 'Menunggu Verifikasi Administrasi');
    }

    public function test_response_only_contains_public_applicant_information(): void
    {
        [$owner, $skema] = $this->createOwnerAndSkema();
        $this->createProposal($owner, $skema, 2, 'lulus');

        $this->actingAs($owner)
            ->getJson(route('api.pengusul_seleksi.index'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'nama_ketua',
                    'judul',
                    'skema',
                    'kategori',
                    'tahun_pelaksanaan',
                    'status',
                ]],
            ])
            ->assertJsonMissingPath('data.0.nidn')
            ->assertJsonMissingPath('data.0.total_dana')
            ->assertJsonMissingPath('data.0.file_proposal');
    }

    public function test_results_are_paginated(): void
    {
        [$owner, $skema] = $this->createOwnerAndSkema();

        foreach (range(1, 3) as $index) {
            $this->createProposal($owner, $skema, 2, 'lulus');
        }

        $this->actingAs($owner)
            ->getJson(route('api.pengusul_seleksi.index', ['per_page' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total', 3)
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('last_page', 2);
    }

    public function test_per_page_is_validated(): void
    {
        [$owner] = $this->createOwnerAndSkema();

        $this->actingAs($owner)
            ->getJson(route('api.pengusul_seleksi.index', ['per_page' => 101]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_guest_cannot_read_the_selection_applicant_api(): void
    {
        $this->getJson(route('api.pengusul_seleksi.index'))
            ->assertUnauthorized();
    }

    private function createOwnerAndSkema(): array
    {
        $owner = User::create([
            'name' => 'Ketua Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        $skema = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Program Internal',
            'nama' => 'Program Internal',
            'is_active' => true,
        ]);

        return [$owner, $skema];
    }

    private function createProposal(
        User $owner,
        Skema $skema,
        int $progress,
        ?string $verificationResult = null,
        ?string $decision = null
    ): Proposal {
        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => $skema->id,
            'kategori' => 'Pengabdian',
            'status_progress' => $progress,
            'status_keputusan' => $decision,
            'submitted_at' => $progress === 0 ? null : now(),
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
}
