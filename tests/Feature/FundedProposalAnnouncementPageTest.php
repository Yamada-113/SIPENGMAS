<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundedProposalAnnouncementPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_the_responsive_funded_proposal_announcement(): void
    {
        $this->withoutVite();
        $user = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen Pengusul',
        ]);

        $this->actingAs($user)
            ->get(route('penerima_hibah.page'))
            ->assertOk()
            ->assertSee('Pengumuman Penerima Hibah')
            ->assertSee('Ketua Pengusul')
            ->assertSee('Judul Proposal')
            ->assertSee('Skema')
            ->assertSee('api\\/penerima-hibah', false)
            ->assertSee('@media (max-width: 575.98px)', false)
            ->assertSee('funded-proposals-table-wrap', false);
    }

    public function test_guest_must_sign_in_to_view_the_funded_proposal_announcement(): void
    {
        $this->get(route('penerima_hibah.page'))
            ->assertRedirect(route('login'));
    }
}
