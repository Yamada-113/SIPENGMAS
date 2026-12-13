<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectionApplicantAnnouncementPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_the_selection_applicant_announcement(): void
    {
        $user = User::create([
            'name' => 'Pengusul Seleksi',
            'username' => 'pengusul-seleksi',
            'role' => 'Dosen Pengusul',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user)
            ->get(route('pengusul_seleksi.page'))
            ->assertOk()
            ->assertSee('Pengumuman Daftar Pengusul Seleksi')
            ->assertSee('Ketua Pengusul')
            ->assertSee('Judul Proposal')
            ->assertSee('Skema')
            ->assertSee('Status')
            ->assertSee(route('api.pengusul_seleksi.index'), false);
    }

    public function test_guest_must_sign_in_to_view_the_selection_applicant_announcement(): void
    {
        $this->get(route('pengusul_seleksi.page'))
            ->assertRedirect(route('login'));
    }
}
