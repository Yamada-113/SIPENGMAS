<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalCoreIdentitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalStatusNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrative_verification_notifies_owner_and_approved_member_only(): void
    {
        $owner = $this->createUser('Dosen Pengusul', ['name' => 'Ketua Pengusul']);
        $member = $this->createUser('Dosen', ['name' => 'Anggota Approved', 'nidn' => '112233']);
        $outsider = $this->createUser('Dosen Pengusul', ['name' => 'Pengusul Lain']);
        $wadek = $this->createUser('Wakil Dekan 3');

        $proposal = $this->createProposal($owner);
        $this->addApprovedMember($proposal, $member);

        $this->actingAs($wadek)
            ->patchJson(
                route('wakil_dekan3.administrative_verification.store', $proposal),
                $this->completeChecklist()
            )
            ->assertOk();

        $notification = $owner->notifications()->firstOrFail();
        $this->assertSame('Verifikasi Administrasi: Lulus', $notification->data['title']);
        $this->assertStringContainsString('Pelatihan Literasi Digital', $notification->data['message']);
        $this->assertStringContainsString('Lulus', $notification->data['message']);
        $this->assertNull($notification->read_at);

        $this->assertSame(1, $member->notifications()->count());
        $this->assertSame(0, $outsider->notifications()->count());
    }

    public function test_saving_the_same_verification_result_does_not_send_duplicate_notification(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $wadek = $this->createUser('Wakil Dekan 3');
        $proposal = $this->createProposal($owner);

        $this->actingAs($wadek)
            ->patchJson(
                route('wakil_dekan3.administrative_verification.store', $proposal),
                $this->completeChecklist()
            )
            ->assertOk();

        $this->actingAs($wadek)
            ->patchJson(
                route('wakil_dekan3.administrative_verification.store', $proposal),
                $this->completeChecklist()
            )
            ->assertOk();

        $this->assertSame(1, $owner->notifications()->count());

        $revision = $this->completeChecklist();
        $revision['hasil'] = 'revisi';
        $revision['catatan_revisi'] = 'RAB perlu diperbaiki.';
        $revision['checklist_items']['rab'] = 'tidak_sesuai';

        $this->actingAs($wadek)
            ->patchJson(
                route('wakil_dekan3.administrative_verification.store', $proposal),
                $revision
            )
            ->assertOk();

        $this->assertSame(2, $owner->notifications()->count());
        $this->assertTrue(
            $owner->notifications()->get()->contains(
                fn ($notification): bool => $notification->data['title'] === 'Verifikasi Administrasi: Tidak Lulus (Revisi)'
            )
        );
    }

    public function test_final_funding_decision_notifies_owner_and_approved_member_only(): void
    {
        $owner = $this->createUser('Dosen Pengusul', ['name' => 'Ketua Pengusul']);
        $member = $this->createUser('Dosen', ['name' => 'Anggota Approved', 'nidn' => '112233']);
        $outsider = $this->createUser('Dosen Pengusul', ['name' => 'Pengusul Lain']);
        $admin = $this->createUser('Admin');

        $proposal = $this->createProposal($owner);
        $this->addApprovedMember($proposal, $member);
        $this->addPassedVerification($proposal, $admin);

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Didanai',
                'dana_disetujui' => 5000000,
                'catatan_keputusan' => 'Disetujui untuk didanai.',
            ])
            ->assertRedirect(route('admin.rekapitulasi'))
            ->assertSessionHas('success');

        $notification = $owner->notifications()->firstOrFail();
        $this->assertSame('Penetapan Status: Didanai', $notification->data['title']);
        $this->assertStringContainsString('Pelatihan Literasi Digital', $notification->data['message']);
        $this->assertStringContainsString('Didanai', $notification->data['message']);

        $this->assertSame(1, $member->notifications()->count());
        $this->assertSame(0, $outsider->notifications()->count());
    }

    public function test_final_decision_cannot_send_the_same_notification_twice(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal($owner);
        $this->addPassedVerification($proposal, $admin);

        $payload = [
            'status_keputusan' => 'Ditolak',
            'catatan_keputusan' => 'Tidak memenuhi kriteria.',
        ];

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), $payload)
            ->assertRedirect(route('admin.rekapitulasi'))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), $payload)
            ->assertSessionHasErrors('status_keputusan');

        $this->assertSame(1, $owner->notifications()->count());
        $this->assertSame('Penetapan Status: Ditolak', $owner->notifications()->first()->data['title']);
    }

    public function test_wakil_rektor_approval_notifies_waiting_for_final_decision(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $wakilRektor = $this->createUser('Wakil Rektor 3');
        $proposal = $this->createProposal($owner, ['status_progress' => 3]);

        $this->actingAs($wakilRektor)
            ->postJson(route('proposal.approve', $proposal))
            ->assertOk();

        $notification = $owner->notifications()->firstOrFail();
        $this->assertSame('Lolos Validasi Akhir', $notification->data['title']);
        $this->assertStringContainsString('Menunggu penetapan status akhir oleh Admin', $notification->data['message']);
    }

    public function test_notification_can_be_marked_as_read(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal($owner);
        $this->addPassedVerification($proposal, $admin);

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Didanai',
                'dana_disetujui' => 5000000,
                'catatan_keputusan' => 'Disetujui untuk didanai.',
            ])
            ->assertSessionHas('success');

        $notification = $owner->notifications()->firstOrFail();
        $this->assertNull($notification->read_at);

        $this->actingAs($owner)
            ->get(route('notification.read', $notification->id))
            ->assertRedirect(route('dosen.detail_proposal', $proposal));

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_notification_bell_and_list_are_visible_for_the_proposal_owner(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $admin = $this->createUser('Admin');
        $proposal = $this->createProposal($owner);
        $this->addPassedVerification($proposal, $admin);

        $this->actingAs($admin)
            ->patch(route('admin.rekapitulasi.keputusan', $proposal), [
                'status_keputusan' => 'Didanai',
                'dana_disetujui' => 5000000,
                'catatan_keputusan' => 'Disetujui untuk didanai.',
            ])
            ->assertSessionHas('success');

        $this->actingAs($owner)
            ->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('navbarDropdownNotif', false)
            ->assertSee('Daftar notifikasi')
            ->assertSee('Penetapan Status: Didanai')
            ->assertSee('notif-item', false)
            ->assertSee(route('notification.read', $owner->notifications()->firstOrFail()->id), false);
    }

    public function test_owner_can_mark_all_notifications_as_read(): void
    {
        $owner = $this->createUser('Dosen Pengusul');
        $proposal = $this->createProposal($owner);

        $proposal->user->notify(new \App\Notifications\NotifProposal([
            'title' => 'Status Berubah',
            'pesan' => 'Status proposal berubah.',
            'proposal_id' => $proposal->id,
            'url' => route('dosen.detail_proposal', $proposal->id),
        ]));

        $this->assertSame(1, $owner->fresh()->unreadNotifications()->count());

        $this->actingAs($owner)
            ->post(route('mark_all_read'))
            ->assertRedirect();

        $this->assertSame(0, $owner->fresh()->unreadNotifications()->count());
    }

    private function createProposal(User $owner, array $attributes = []): Proposal
    {
        $proposal = Proposal::create(array_merge([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
            'kategori' => 'Pengabdian',
            'status_progress' => 1,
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

    private function addApprovedMember(Proposal $proposal, User $member): void
    {
        $proposal->anggotaDosen()->create([
            'nidn' => $member->nidn,
            'nama' => $member->name,
            'fakultas' => 'Teknologi Informasi',
            'prodi' => 'Teknik Informatika',
            'peran' => 'Anggota',
            'is_approved_dosen' => 1,
        ]);
    }

    private function addPassedVerification(Proposal $proposal, User $verifier): void
    {
        $proposal->verificationChecklist()->create([
            'checklist_items' => $this->completeChecklist()['checklist_items'],
            'hasil' => 'lulus',
            'verified_by' => $verifier->id,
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
            'catatan_revisi' => null,
        ];
    }

    private function createUser(string $role, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => $role,
            'role' => $role,
        ], $attributes));
    }
}
