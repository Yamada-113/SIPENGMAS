<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalProposalDecisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_fund_a_proposal_after_administrative_verification_passes(): void
    {
        $this->withoutVite();
        $admin = $this->createUser('Admin');
        $chair = $this->createUser('Wakil Dekan 3', ['nidn' => '1122334455']);
        $proposal = $this->createProposal($chair);
        $this->createVerification($proposal, $admin, 'lulus');

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Didanai',
                'catatan_keputusan' => 'Disetujui untuk didanai.',
            ])
            ->assertRedirect(route('admin.rekapitulasi'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('proposal', [
            'id' => $proposal->id,
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
            'catatan_keputusan' => 'Disetujui untuk didanai.',
            'keputusan_oleh' => $admin->id,
        ]);
        $this->assertNotNull($proposal->refresh()->keputusan_pada);
        $pengesahan = $proposal->pengesahan()->firstOrFail();
        $this->assertSame('menunggu_pengesahan', $pengesahan->status_pengesahan);
        $this->assertSame('Wakil Dekan 3', $pengesahan->pengesah_role);
        $this->assertSame('Prodi', $pengesahan->jalur_pengesahan);
        $this->assertSame($chair->name, $pengesahan->nama_menyetujui);
        $this->assertSame('NIP-'.$chair->id, $pengesahan->nip_menyetujui);
        $this->assertNotNull($pengesahan->dialihkan_pada);

        $this->actingAs($chair)
            ->getJson(route('wakil_dekan3.api.antrian_pengesahan'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $proposal->id)
            ->assertJsonPath('data.0.jalur_pengesahan', 'Prodi')
            ->assertJsonPath('data.0.penanda_tangan.nama', $chair->name);

        $this->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Pelacakan Keputusan dan Pengesahan')
            ->assertSee('Dialihkan ke antrean pengesahan Wakil Dekan 3')
            ->assertSee('Jalur Prodi')
            ->assertSee('Penanda tangan lembar pengesahan')
            ->assertSee($chair->name)
            ->assertSee('NIP '.$chair->nidn);
    }

    public function test_wakil_rektor_approval_does_not_set_the_final_funding_decision(): void
    {
        $wakilRektor = $this->createUser('Wakil Rektor 3');
        $proposal = $this->createProposal();

        $this->actingAs($wakilRektor)
            ->from(route('wakil_rektor.validasi'))
            ->patch(route('wakil_rektor.validasi.keputusan', $proposal), [
                'keputusan' => 'terima',
            ])
            ->assertRedirect(route('wakil_rektor.validasi'))
            ->assertSessionHas('success');

        $proposal->refresh();
        $this->assertSame(4, $proposal->status_progress);
        $this->assertNull($proposal->status_keputusan);
        $this->assertNull($proposal->catatan_keputusan);
        $this->assertNull($proposal->keputusan_oleh);
    }

    public function test_admin_cannot_fund_a_proposal_without_a_passing_administrative_verification(): void
    {
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal();
        $this->createVerification($proposal, $admin, 'revisi');

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Didanai',
                'catatan_keputusan' => 'Disetujui.',
            ])
            ->assertSessionHasErrors('status_keputusan');

        $this->assertDatabaseMissing('proposal', [
            'id' => $proposal->id,
            'status_keputusan' => 'Didanai',
        ]);
    }

    public function test_funded_proposal_keeps_its_pusat_path_in_the_signing_queue(): void
    {
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal();
        $proposal->update(['skala_pelaksanaan' => 'Pusat']);
        $this->createVerification($proposal, $admin, 'lulus');

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Didanai',
                'catatan_keputusan' => 'Lulus seleksi.',
            ])
            ->assertRedirect(route('admin.rekapitulasi'));

        $this->assertSame('Pusat', $proposal->pengesahan()->firstOrFail()->jalur_pengesahan);
    }

    public function test_final_decision_requires_a_passing_administrative_verification(): void
    {
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal();

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Tidak Didanai',
                'catatan_keputusan' => 'Belum memenuhi prioritas pendanaan.',
            ])
            ->assertSessionHasErrors('status_keputusan');
    }

    public function test_admin_can_set_not_funded_with_a_decision_note_after_administrative_passes(): void
    {
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal();
        $this->createVerification($proposal, $admin, 'lulus');

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Tidak Didanai',
                'catatan_keputusan' => 'Belum memenuhi prioritas pendanaan.',
            ])
            ->assertRedirect(route('admin.rekapitulasi'))
            ->assertSessionHas('success');

        $proposal->refresh();
        $this->assertSame(99, $proposal->status_progress);
        $this->assertSame('Tidak Didanai', $proposal->status_label);
        $this->assertSame('danger', $proposal->status_color);
        $this->assertSame('Belum memenuhi prioritas pendanaan.', $proposal->catatan_keputusan);
        $this->assertSame('tidak_didanai', $proposal->pengesahan()->firstOrFail()->status_pengesahan);
        $this->assertNull($proposal->pengesahan()->firstOrFail()->pengesah_role);
        $this->assertNull($proposal->pengesahan()->firstOrFail()->dialihkan_pada);

        $this->actingAs($this->createUser('Wakil Dekan 3'))
            ->getJson(route('wakil_dekan3.api.antrian_pengesahan'))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($proposal->user)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Tidak masuk antrean pengesahan Wakil Dekan 3')
            ->assertSee('Proposal berstatus Tidak Didanai.');
    }

    public function test_non_admin_cannot_set_a_final_decision(): void
    {
        $wakilRektor = $this->createUser('Wakil Rektor 3');
        $proposal = $this->createProposal();

        $this->actingAs($wakilRektor)
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Didanai',
                'catatan_keputusan' => 'Disetujui.',
            ])
            ->assertForbidden();
    }

    public function test_wakil_dekan_cannot_forward_a_proposal_before_administrative_passes(): void
    {
        $admin = $this->createUser('Admin');
        $wakilDekan = $this->createUser('Wakil Dekan 3');
        $proposal = $this->createProposal(null, ['status_progress' => 1]);
        $this->createVerification($proposal, $admin, 'revisi');

        $this->actingAs($wakilDekan)
            ->from(route('wakil_dekan3.validasi'))
            ->patch(route('wakil_dekan3.validasi.keputusan', $proposal), [
                'keputusan' => 'terima',
            ])
            ->assertSessionHasErrors('keputusan');

        $this->assertSame(1, $proposal->refresh()->status_progress);
    }

    public function test_non_wakil_dekan_cannot_approve_proposals_in_the_wakil_dekan_queue(): void
    {
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal(null, ['status_progress' => 1]);
        $this->createVerification($proposal, $admin, 'lulus');

        $this->actingAs($admin)
            ->patch(route('wakil_dekan3.validasi.keputusan', $proposal), [
                'keputusan' => 'terima',
            ])
            ->assertForbidden();

        $this->assertSame(1, $proposal->refresh()->status_progress);
    }

    public function test_funding_decision_requires_a_decision_note(): void
    {
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal();
        $this->createVerification($proposal, $admin, 'lulus');

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Didanai',
            ])
            ->assertSessionHasErrors([
                'catatan_keputusan' => 'Catatan penetapan wajib diisi.',
            ]);
    }

    public function test_admin_sees_decision_form_only_after_administrative_verification_passes(): void
    {
        $this->withoutVite();
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal();

        $this->actingAs($admin)
            ->get(route('admin.rekapitulasi.detail', $proposal))
            ->assertOk()
            ->assertSee('Keputusan akhir belum dapat ditetapkan.')
            ->assertDontSee('name="status_keputusan"', false);

        $this->createVerification($proposal, $admin, 'lulus');

        $this->get(route('admin.rekapitulasi.detail', $proposal))
            ->assertOk()
            ->assertSee('Penetapan Status Seleksi')
            ->assertSee('name="status_keputusan"', false)
            ->assertSee('value="Didanai"', false)
            ->assertSee('value="Tidak Didanai"', false)
            ->assertSee('name="catatan_keputusan"', false)
            ->assertSee(route('admin.rekapitulasi.keputusan', $proposal));
    }

    public function test_admin_rekapitulasi_shows_selection_stage_after_checklist_passes(): void
    {
        $this->withoutVite();
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal(null, ['status_progress' => 1]);
        $this->createVerification($proposal, $admin, 'lulus');

        $this->actingAs($admin)
            ->get(route('admin.rekapitulasi'))
            ->assertOk()
            ->assertSee('Menunggu Penetapan Status Seleksi')
            ->assertDontSee('Menunggu Verifikasi Administrasi');
    }

    public function test_proposal_owner_sees_final_decision_and_note_on_the_detail_page(): void
    {
        $this->withoutVite();
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal($owner, [
            'status_progress' => 99,
            'status_keputusan' => 'Tidak Didanai',
            'catatan_keputusan' => 'Belum memenuhi prioritas pendanaan.',
        ]);

        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Tidak Didanai')
            ->assertSee('Catatan Penetapan')
            ->assertSee('Belum memenuhi prioritas pendanaan.');
    }

    public function test_wakil_dekan_penelitian_signature_queue_is_restricted_to_penelitian_proposals(): void
    {
        $this->withoutVite();
        $admin = $this->createUser('Admin');
        $wakilDekan3 = $this->createUser('Wakil Dekan 3');
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian');

        $penelitianProposal = $this->createProposal(null, ['kategori' => 'Penelitian']);
        $pengabdianProposal = $this->createProposal(null, ['kategori' => 'Pengabdian']);
        $this->createVerification($penelitianProposal, $admin, 'lulus');
        $this->createVerification($pengabdianProposal, $admin, 'lulus');

        $this->actingAs($admin)
            ->patch(route('admin.rekapitulasi.keputusan', $penelitianProposal), [
                'status_keputusan' => 'Didanai',
                'catatan_keputusan' => 'Didanai penelitian.',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('admin.rekapitulasi.keputusan', $pengabdianProposal), [
                'status_keputusan' => 'Didanai',
                'catatan_keputusan' => 'Didanai pengabdian.',
            ])
            ->assertRedirect();

        $this->assertSame('Wakil Dekan Penelitian', $penelitianProposal->pengesahan()->firstOrFail()->pengesah_role);
        $this->assertSame('Wakil Dekan 3', $pengabdianProposal->pengesahan()->firstOrFail()->pengesah_role);

        $this->actingAs($wakilDekanPenelitian)
            ->getJson(route('wakil_dekan3.api.antrian_pengesahan'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $penelitianProposal->id)
            ->assertJsonPath('data.0.kategori', 'Penelitian');

        $this->actingAs($wakilDekan3)
            ->getJson(route('wakil_dekan3.api.antrian_pengesahan'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $penelitianProposal->id, 'kategori' => 'Penelitian'])
            ->assertJsonFragment(['id' => $pengabdianProposal->id, 'kategori' => 'Pengabdian']);
    }

    private function createProposal(?User $owner = null, array $attributes = []): Proposal
    {
        $owner ??= $this->createUser('Dosen Pengusul');

        $proposal = Proposal::create(array_merge([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'status_progress' => 3,
        ], $attributes));
        $proposal->pengesahan()->create([
            'kota' => 'Jakarta',
            'jabatan_mengetahui' => 'Dekan',
            'nama_mengetahui' => 'Pejabat Mengetahui',
            'nip_mengetahui' => '1001',
            'jabatan_menyetujui' => 'Wakil Dekan 3',
            'nama_menyetujui' => $owner->name,
            'nip_menyetujui' => 'NIP-'.$owner->id,
        ]);
        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => 'Pelatihan Literasi Digital',
            'abstrak' => 'Abstrak proposal.',
            'keyword' => 'literasi',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Pendidikan',
        ]);

        return $proposal;
    }

    private function createVerification(Proposal $proposal, User $verifier, string $result): void
    {
        $proposal->verificationChecklist()->create([
            'checklist_items' => [
                'lembar_pengesahan' => 'sesuai',
                'format_template' => 'sesuai',
                'identitas_tim' => 'sesuai',
                'rab' => 'sesuai',
                'lampiran' => 'sesuai',
                'mitra_sasaran' => 'sesuai',
            ],
            'hasil' => $result,
            'verified_by' => $verifier->id,
        ]);
    }

    private function createUser(string $role, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $role,
            'role' => $role,
        ], $attributes));
    }
}
