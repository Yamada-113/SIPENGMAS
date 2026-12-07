<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalPenanggungJawabHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalPenanggungJawabAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assigns_exactly_one_dosen_penanggung_jawab_and_records_history(): void
    {
        $admin = $this->createUser('Admin');
        $assignee = $this->createUser('Dosen Penanggung Jawab');
        $proposal = $this->createProposal();

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), [
                'penanggung_jawab_id' => $assignee->id,
            ])
            ->assertRedirect(route('admin.rekapitulasi'))
            ->assertSessionHas('success');

        $this->assertSame($assignee->id, $proposal->refresh()->penanggung_jawab_id);
        $this->assertDatabaseHas('proposal_penanggung_jawab_histories', [
            'proposal_id' => $proposal->id,
            'previous_user_id' => null,
            'new_user_id' => $assignee->id,
            'new_user_name' => $assignee->name,
            'assigned_by' => $admin->id,
            'assigned_by_name' => $admin->name,
        ]);
        $this->assertSame(1, ProposalPenanggungJawabHistory::where('proposal_id', $proposal->id)->count());
    }

    public function test_admin_detail_displays_assignment_form_current_assignee_and_history(): void
    {
        $this->withoutVite();
        $admin = $this->createUser('Admin');
        $assignee = $this->createUser('Dosen Penanggung Jawab');
        $ineligibleUser = $this->createUser('Dosen');
        $proposal = $this->createProposal();

        $this->actingAs($admin)
            ->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), [
                'penanggung_jawab_id' => $assignee->id,
            ]);

        $this->get(route('admin.rekapitulasi.detail', $proposal))
            ->assertOk()
            ->assertSee('Penanggung Jawab Aktif')
            ->assertSee($assignee->name)
            ->assertSee('Riwayat Penetapan')
            ->assertSee('name="penanggung_jawab_id"', false)
            ->assertSee(route('admin.rekapitulasi.penanggung_jawab', $proposal))
            ->assertSee('value="'.$assignee->id.'"', false)
            ->assertDontSee('value="'.$ineligibleUser->id.'"', false);
    }

    public function test_reassignment_keeps_one_current_assignee_and_records_both_changes(): void
    {
        $admin = $this->createUser('Admin');
        $firstAssignee = $this->createUser('Dosen Penanggung Jawab');
        $secondAssignee = $this->createUser('Dosen Penanggung Jawab');
        $proposal = $this->createProposal();

        foreach ([$firstAssignee, $secondAssignee] as $assignee) {
            $this->actingAs($admin)
                ->from(route('admin.rekapitulasi'))
                ->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), [
                    'penanggung_jawab_id' => $assignee->id,
                ])
                ->assertRedirect(route('admin.rekapitulasi'));
        }

        $proposal->refresh();
        $this->assertSame($secondAssignee->id, $proposal->penanggung_jawab_id);
        $this->assertSame(2, $proposal->penanggungJawabHistories()->count());
        $this->assertDatabaseHas('proposal_penanggung_jawab_histories', [
            'proposal_id' => $proposal->id,
            'previous_user_id' => $firstAssignee->id,
            'previous_user_name' => $firstAssignee->name,
            'new_user_id' => $secondAssignee->id,
            'new_user_name' => $secondAssignee->name,
        ]);
    }

    public function test_non_admin_cannot_assign_a_proposal_penanggung_jawab(): void
    {
        $assignee = $this->createUser('Dosen Penanggung Jawab');
        $proposal = $this->createProposal();

        $this->actingAs($this->createUser('Dosen Penanggung Jawab'))
            ->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), [
                'penanggung_jawab_id' => $assignee->id,
            ])
            ->assertForbidden();

        $this->assertNull($proposal->refresh()->penanggung_jawab_id);
        $this->assertDatabaseCount('proposal_penanggung_jawab_histories', 0);
    }

    public function test_admin_cannot_assign_a_user_without_the_dosen_penanggung_jawab_role(): void
    {
        $admin = $this->createUser('Admin');
        $dosen = $this->createUser('Dosen');
        $proposal = $this->createProposal();

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), [
                'penanggung_jawab_id' => $dosen->id,
            ])
            ->assertSessionHasErrors('penanggung_jawab_id');

        $this->assertNull($proposal->refresh()->penanggung_jawab_id);
        $this->assertDatabaseCount('proposal_penanggung_jawab_histories', 0);
    }

    public function test_admin_cannot_submit_multiple_active_penanggung_jawab_ids(): void
    {
        $admin = $this->createUser('Admin');
        $firstAssignee = $this->createUser('Dosen Penanggung Jawab');
        $secondAssignee = $this->createUser('Dosen Penanggung Jawab');
        $proposal = $this->createProposal();

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), [
                'penanggung_jawab_ids' => [$firstAssignee->id, $secondAssignee->id],
            ])
            ->assertSessionHasErrors('penanggung_jawab_ids');

        $this->assertNull($proposal->refresh()->penanggung_jawab_id);
        $this->assertDatabaseCount('proposal_penanggung_jawab_histories', 0);

        $this->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), [
            'penanggung_jawab_id' => [$firstAssignee->id, $secondAssignee->id],
        ])->assertSessionHasErrors('penanggung_jawab_id');
    }

    public function test_repeating_the_same_assignment_does_not_create_duplicate_history(): void
    {
        $admin = $this->createUser('Admin');
        $assignee = $this->createUser('Dosen Penanggung Jawab');
        $proposal = $this->createProposal();
        $payload = ['penanggung_jawab_id' => $assignee->id];

        $this->actingAs($admin)
            ->from(route('admin.rekapitulasi'))
            ->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), $payload);
        $this->patch(route('admin.rekapitulasi.penanggung_jawab', $proposal), $payload);

        $this->assertSame(1, $proposal->penanggungJawabHistories()->count());
    }

    private function createProposal(): Proposal
    {
        $owner = $this->createUser('Dosen Pengusul');

        return Proposal::create([
            'user_id' => $owner->id,
            'tahun_pelaksanaan' => 2026,
            'skala_pelaksanaan' => 'Prodi',
            'skema' => 1,
        ]);
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'role' => $role,
        ]);
    }
}
