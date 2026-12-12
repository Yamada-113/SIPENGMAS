<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WakilDekanPenelitianAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_wakil_dekan_penelitian_account_with_hashed_password(): void
    {
        $admin = $this->createUser('Admin');

        $this->actingAs($admin)
            ->post(route('admin.manajemen_user.store'), [
                'name' => 'Wakil Dekan Penelitian',
                'username' => 'wadek_penelitian_baru',
                'password' => 'rahasia123',
                'role' => 'Wakil Dekan Penelitian',
                'nidn' => '9988776655',
            ])
            ->assertRedirect();

        $account = User::where('username', 'wadek_penelitian_baru')->firstOrFail();

        $this->assertSame('Wakil Dekan Penelitian', $account->role);
        $this->assertSame('Penelitian', $account->jalur);
        $this->assertNotSame('rahasia123', $account->password);
        $this->assertTrue(Hash::check('rahasia123', $account->password));
    }

    public function test_non_admin_cannot_create_wakil_dekan_account(): void
    {
        $dosen = $this->createUser('Dosen Pengusul');

        $this->actingAs($dosen)
            ->post(route('admin.manajemen_user.store'), [
                'name' => 'Wakil Dekan Penelitian',
                'username' => 'wadek_penelitian_ilegal',
                'password' => 'rahasia123',
                'role' => 'Wakil Dekan Penelitian',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', [
            'username' => 'wadek_penelitian_ilegal',
        ]);
    }

    public function test_wakil_dekan_penelitian_is_redirected_to_the_signature_queue(): void
    {
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian');

        $this->actingAs($wakilDekanPenelitian)
            ->get(route('dashboard'))
            ->assertRedirect(route('wakil_dekan3.signature_queue'));
    }

    public function test_wakil_dekan_penelitian_only_sees_penelitian_proposals_in_the_queue(): void
    {
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian');
        $penelitian = $this->createProposal('Penelitian', 'Wakil Dekan Penelitian');
        $pengabdian = $this->createProposal('Pengabdian', 'Wakil Dekan 3');

        $this->actingAs($wakilDekanPenelitian)
            ->getJson(route('wakil_dekan3.api.antrian_pengesahan'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $penelitian->id)
            ->assertJsonPath('data.0.kategori', 'Penelitian')
            ->assertJsonMissing(['id' => $pengabdian->id]);
    }

    public function test_wakil_dekan_penelitian_cannot_open_the_pengabdian_queue(): void
    {
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian');

        $this->actingAs($wakilDekanPenelitian)
            ->getJson(route('wakil_dekan3.api.antrian_pengesahan', ['jalur' => 'Pengabdian']))
            ->assertForbidden();
    }

    public function test_wakil_dekan_3_signature_queue_handles_both_categories(): void
    {
        $wakilDekan3 = $this->createUser('Wakil Dekan 3');
        $penelitian = $this->createProposal('Penelitian', 'Wakil Dekan Penelitian');
        $pengabdian = $this->createProposal('Pengabdian', 'Wakil Dekan 3');

        $this->actingAs($wakilDekan3)
            ->getJson(route('wakil_dekan3.api.antrian_pengesahan'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $penelitian->id, 'kategori' => 'Penelitian'])
            ->assertJsonFragment(['id' => $pengabdian->id, 'kategori' => 'Pengabdian']);
    }

    public function test_wakil_dekan_penelitian_cannot_open_pengabdian_proposal_detail(): void
    {
        $this->withoutVite();
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian');
        $pengabdian = $this->createProposal('Pengabdian', 'Wakil Dekan 3');

        $this->actingAs($wakilDekanPenelitian)
            ->get(route('wakil_dekan3.validasi.detail', $pengabdian->id))
            ->assertForbidden();
    }

    public function test_wakil_dekan_penelitian_can_open_penelitian_proposal_detail(): void
    {
        $this->withoutVite();
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian');
        $penelitian = $this->createProposal('Penelitian', 'Wakil Dekan Penelitian');

        $this->actingAs($wakilDekanPenelitian)
            ->get(route('wakil_dekan3.validasi.detail', $penelitian->id))
            ->assertOk();
    }

    public function test_wakil_dekan_3_can_open_both_proposal_details(): void
    {
        $this->withoutVite();
        $wakilDekan3 = $this->createUser('Wakil Dekan 3');
        $penelitian = $this->createProposal('Penelitian', 'Wakil Dekan Penelitian');
        $pengabdian = $this->createProposal('Pengabdian', 'Wakil Dekan 3');

        $this->actingAs($wakilDekan3)
            ->get(route('wakil_dekan3.validasi.detail', $penelitian->id))
            ->assertOk();

        $this->actingAs($wakilDekan3)
            ->get(route('wakil_dekan3.validasi.detail', $pengabdian->id))
            ->assertOk();
    }

    public function test_signature_queue_uses_the_active_wakil_dekan_account_as_signer(): void
    {
        $wakilDekan3 = $this->createUser('Wakil Dekan 3', ['nidn' => '1111111111']);
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian', ['nidn' => '1212121212']);
        $this->createProposal('Penelitian', 'Wakil Dekan Penelitian');
        $this->createProposal('Pengabdian', 'Wakil Dekan 3');

        $this->actingAs($wakilDekan3)
            ->getJson(route('wakil_dekan3.api.antrian_pengesahan'))
            ->assertOk()
            ->assertJsonFragment([
                'penanda_tangan' => [
                    'nama' => $wakilDekanPenelitian->name,
                    'nip' => '1212121212',
                    'jabatan' => 'Wakil Dekan Penelitian',
                ],
            ])
            ->assertJsonFragment([
                'penanda_tangan' => [
                    'nama' => $wakilDekan3->name,
                    'nip' => '1111111111',
                    'jabatan' => 'Wakil Dekan 3',
                ],
            ]);
    }

    public function test_proposal_detail_shows_the_active_wakil_dekan_as_signer(): void
    {
        $this->withoutVite();
        $owner = $this->createUser('Dosen Pengusul');
        $this->createUser('Wakil Dekan Penelitian', [
            'name' => 'Dr. Wakil Dekan Penelitian',
            'nidn' => '1212121212',
        ]);
        $proposal = $this->createProposal('Penelitian', 'Wakil Dekan Penelitian', $owner);
        $proposal->pengesahan->update(['nama_menyetujui' => 'Nama Manual Lama']);

        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Dr. Wakil Dekan Penelitian')
            ->assertSee('NIP 1212121212')
            ->assertDontSee('Nama Manual Lama');
    }

    public function test_proposal_detail_informs_when_no_active_wakil_dekan_exists(): void
    {
        $this->withoutVite();
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal('Penelitian', 'Wakil Dekan Penelitian', $owner);

        $this->actingAs($owner)
            ->get(route('dosen.detail_proposal', $proposal))
            ->assertOk()
            ->assertSee('Belum ada akun Wakil Dekan aktif untuk jalur ini.');
    }

    private function createUser(string $role, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $role,
            'role' => $role,
        ], $attributes));
    }

    private function createProposal(string $kategori, string $pengesahRole, ?User $owner = null): Proposal
    {
        $owner ??= $this->createUser('Dosen Pengusul');

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => $kategori,
            'status_progress' => 4,
            'status_keputusan' => 'Didanai',
        ]);

        $proposal->pengesahan()->create([
            'kota' => 'Jakarta',
            'jabatan_mengetahui' => 'Dekan',
            'nama_mengetahui' => 'Pejabat Mengetahui',
            'nip_mengetahui' => '1001',
            'jabatan_menyetujui' => $pengesahRole,
            'nama_menyetujui' => $owner->name,
            'nip_menyetujui' => 'NIP-'.$owner->id,
            'status_pengesahan' => 'menunggu_pengesahan',
            'pengesah_role' => $pengesahRole,
        ]);

        ProposalCoreIdentitas::create([
            'proposal_id' => $proposal->id,
            'judul' => 'Pelatihan Literasi Digital',
            'abstrak' => 'Abstrak proposal.',
            'keyword' => 'literasi',
            'periode_kegiatan' => 1,
            'bidang_fokus' => 'Pendidikan',
        ]);

        $proposal->verificationChecklist()->create([
            'checklist_items' => [
                'lembar_pengesahan' => 'sesuai',
                'format_template' => 'sesuai',
                'identitas_tim' => 'sesuai',
                'rab' => 'sesuai',
                'lampiran' => 'sesuai',
                'mitra_sasaran' => 'sesuai',
            ],
            'hasil' => 'lulus',
            'verified_by' => $owner->id,
        ]);

        return $proposal;
    }
}
