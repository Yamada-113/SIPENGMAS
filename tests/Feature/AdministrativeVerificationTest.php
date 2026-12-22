<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use App\Models\VerificationChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrativeVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_wakil_dekan_can_load_the_checklist_for_a_pending_proposal(): void
    {
        $proposal = $this->createProposal();

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->getJson(route('wakil_dekan3.administrative_verification.show', $proposal))
            ->assertOk()
            ->assertJsonPath('proposal.status', 'Menunggu Verifikasi')
            ->assertJsonCount(6, 'checklist')
            ->assertJsonPath('checklist.0.key', 'lembar_pengesahan')
            ->assertJsonPath('checklist.5.key', 'mitra_sasaran');

        $this->get(route('wakil_dekan3.administrative_verification.page', $proposal))
            ->assertOk()
            ->assertSee('Checklist Pemeriksaan Administrasi')
            ->assertSee('Tidak Lulus (Revisi)')
            ->assertSee('Simpan Hasil');
    }

    public function test_pending_proposal_queues_checklist_link_only_for_wakil_dekan(): void
    {
        $proposal = $this->createProposal();

        $this->actingAs($this->createUser('Admin'))
            ->get(route('admin.rekapitulasi'))
            ->assertOk()
            ->assertDontSee(route('wakil_dekan3.administrative_verification.page', $proposal));

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->get(route('wakil_dekan3.validasi'))
            ->assertOk()
            ->assertSee(route('wakil_dekan3.administrative_verification.page', $proposal));
    }

    public function test_wakil_dekan_3_detail_page_guards_validation_until_checklist_passes(): void
    {
        $this->withoutVite();
        $proposal = $this->createProposal();

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->get(route('wakil_dekan3.validasi.detail', $proposal))
            ->assertOk()
            ->assertSee('Pemeriksaan administrasi belum lulus.')
            ->assertSee(route('wakil_dekan3.administrative_verification.page', $proposal))
            ->assertSee('disabled title="Selesaikan pemeriksaan administrasi terlebih dahulu"', false);

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $this->completeChecklist())
            ->assertOk();

        $this->get(route('wakil_dekan3.validasi.detail', $proposal))
            ->assertOk()
            ->assertSee('Pemeriksaan administrasi <strong>Lulus</strong>.', false)
            ->assertDontSee('disabled title="Selesaikan pemeriksaan administrasi terlebih dahulu"', false);
    }

    public function test_wakil_dekan_penelitian_does_not_see_decision_panel_on_detail_page(): void
    {
        $this->withoutVite();
        $proposal = $this->createProposal();
        $proposal->update(['kategori' => 'Penelitian']);

        $this->actingAs($this->createUser('Wakil Dekan Penelitian'))
            ->get(route('wakil_dekan3.validasi.detail', $proposal))
            ->assertOk()
            ->assertDontSee('Keputusan Validasi')
            ->assertDontSee('Validasi / Setujui');
    }

    public function test_proposer_cannot_read_or_save_the_administrative_checklist(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal($owner);

        $this->actingAs($owner)
            ->get(route('wakil_dekan3.administrative_verification.page', $proposal))
            ->assertForbidden();

        $this->actingAs($owner)
            ->getJson(route('wakil_dekan3.administrative_verification.show', $proposal))
            ->assertForbidden();

        $this->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $this->completeChecklist())
            ->assertForbidden();

        $this->assertDatabaseCount('verification_checklists', 0);
    }

    public function test_admin_cannot_read_or_save_the_administrative_checklist(): void
    {
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal();

        $this->actingAs($admin)
            ->get(route('wakil_dekan3.administrative_verification.page', $proposal))
            ->assertForbidden();

        $this->getJson(route('wakil_dekan3.administrative_verification.show', $proposal))
            ->assertForbidden();

        $this->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $this->completeChecklist())
            ->assertForbidden();

        $this->assertDatabaseCount('verification_checklists', 0);
    }

    public function test_revision_result_requires_a_reason_and_saves_the_checklist(): void
    {
        $wadek = $this->createUser('Wakil Dekan 3');
        $proposal = $this->createProposal();
        $payload = $this->completeChecklist();
        $payload['hasil'] = 'revisi';
        $payload['checklist_items']['rab'] = 'tidak_sesuai';

        $this->actingAs($wadek)
            ->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('catatan_revisi')
            ->assertJsonPath(
                'errors.catatan_revisi.0',
                'Catatan alasan revisi wajib diisi jika hasil Tidak Lulus (Revisi).'
            );

        $payload['catatan_revisi'] = 'RAB perlu diperbaiki.';
        $this->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $payload)
            ->assertOk()
            ->assertJsonPath('data.hasil', 'revisi')
            ->assertJsonPath('data.catatan_revisi', 'RAB perlu diperbaiki.')
            ->assertJsonPath('data.checklist_items.rab', 'tidak_sesuai');

        $this->assertDatabaseHas('verification_checklists', [
            'proposal_id' => $proposal->id,
            'hasil' => 'revisi',
            'catatan_revisi' => 'RAB perlu diperbaiki.',
            'verified_by' => $wadek->id,
        ]);
    }

    public function test_lulus_requires_every_checklist_item_to_be_sesuai(): void
    {
        $proposal = $this->createProposal();
        $payload = $this->completeChecklist();
        $payload['checklist_items']['lampiran'] = 'tidak_sesuai';

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('checklist_items');

        $this->assertDatabaseCount('verification_checklists', 0);
    }

    public function test_checklist_cannot_be_read_or_saved_when_proposal_is_not_waiting_for_verification(): void
    {
        $proposal = $this->createProposal(status: 2);
        $wadek = $this->createUser('Wakil Dekan 3');

        $this->actingAs($wadek)
            ->getJson(route('wakil_dekan3.administrative_verification.show', $proposal))
            ->assertForbidden();

        $this->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $this->completeChecklist())
            ->assertForbidden();

        $this->assertDatabaseCount('verification_checklists', 0);
    }

    public function test_invalid_checklist_items_are_rejected(): void
    {
        $proposal = $this->createProposal();
        $payload = $this->completeChecklist();
        unset($payload['checklist_items']['mitra_sasaran']);

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('checklist_items.mitra_sasaran')
            ->assertJsonFragment([
                'checklist_items.mitra_sasaran' => ['Pilih hasil pemeriksaan untuk item Mitra sasaran.'],
            ]);

        $this->assertDatabaseCount('verification_checklists', 0);
    }

    public function test_saved_checklist_can_be_loaded_again_and_updated(): void
    {
        $proposal = $this->createProposal();
        $wadek = $this->createUser('Wakil Dekan 3');
        $payload = $this->completeChecklist();

        $this->actingAs($wadek)
            ->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $payload)
            ->assertOk();

        $this->getJson(route('wakil_dekan3.administrative_verification.show', $proposal))
            ->assertOk()
            ->assertJsonPath('checklist.0.hasil', 'sesuai')
            ->assertJsonPath('hasil', 'lulus');

        $payload['hasil'] = 'revisi';
        $payload['checklist_items']['rab'] = 'tidak_sesuai';
        $payload['catatan_revisi'] = 'Lampirkan rincian RAB.';
        $this->patchJson(route('wakil_dekan3.administrative_verification.store', $proposal), $payload)
            ->assertOk();

        $this->assertSame(1, VerificationChecklist::where('proposal_id', $proposal->id)->count());
    }

    private function createProposal(?User $owner = null, int $status = 1): Proposal
    {
        $owner ??= $this->createUser('Dosen Pengusul');

        return Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'status_progress' => $status,
        ]);
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'role' => $role,
        ]);
    }

    private function completeChecklist(): array
    {
        return [
            'checklist_items' => [
                'lembar_pengesahan' => 'sesuai',
                'format_template' => 'sesuai',
                'identitas_tim' => 'sesuai',
                'rab' => 'sesuai',
                'lampiran' => 'sesuai',
                'mitra_sasaran' => 'sesuai',
            ],
            'hasil' => 'lulus',
        ];
    }
}
