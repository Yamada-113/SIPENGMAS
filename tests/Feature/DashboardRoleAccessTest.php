<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_dashboard_redirects_admin_to_admin_dashboard(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_central_dashboard_redirects_dosen_to_dosen_dashboard(): void
    {
        $user = User::create([
            'name' => 'Dosen',
            'role' => 'Dosen',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('dosen.dashboard'));
    }

    public function test_central_dashboard_redirects_wakil_dekan_penelitian_to_signature_queue(): void
    {
        $user = User::create([
            'name' => 'Wakil Dekan Penelitian',
            'role' => 'Wakil Dekan Penelitian',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('wakil_dekan3.signature_queue'));
    }

    public function test_user_seeder_creates_wakil_dekan_penelitian_account(): void
    {
        $this->seed(\Database\Seeders\UserSeeder::class);

        $this->assertDatabaseHas('users', [
            'username' => 'wadek_penelitian',
            'role' => 'Wakil Dekan Penelitian',
        ]);
    }

    public function test_central_dashboard_rejects_an_unknown_role(): void
    {
        $user = User::create([
            'name' => 'Role Tidak Dikenal',
            'role' => 'Role Tidak Dikenal',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_rejects_an_authenticated_user_with_a_different_role(): void
    {
        $user = User::create([
            'name' => 'Dosen Pengusul',
            'role' => 'Dosen',
        ]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_redirects_a_guest_to_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_guests_are_redirected_to_login_for_each_integrated_module(): void
    {
        foreach (['dosen.penelitian', 'dosen.pengabdian'] as $moduleRoute) {
            $this->get(route($moduleRoute))
                ->assertRedirect(route('login'));
        }
    }

    public function test_dosen_dashboard_shows_both_integrated_module_tabs(): void
    {
        $user = User::create([
            'name' => 'Dosen',
            'role' => 'Dosen',
        ]);

        $this->actingAs($user)
            ->get(route('dosen.penelitian'))
            ->assertOk()
            ->assertDontSee('class="btn btn-secondary btn-sm d-flex align-items-center shadow-sm"', false)
            ->assertDontSee('class="btn btn-outline-secondary btn-sm d-flex align-items-center shadow-sm"', false)
            ->assertSee('class="nav-link active" id="penelitian-tab"', false)
            ->assertSee('href="' . route('dosen.penelitian') . '"', false)
            ->assertSee('data-bs-toggle="tab" data-bs-target="#penelitian-pane"', false)
            ->assertSee('id="pengabdian-tab"', false)
            ->assertSee('href="' . route('dosen.pengabdian') . '"', false)
            ->assertSee('data-bs-toggle="tab" data-bs-target="#pengabdian-pane"', false)
            ->assertSee('class="tab-pane fade show active" id="penelitian-pane"', false)
            ->assertSee('window.history.replaceState', false)
            ->assertSee('Usulan Penelitian Baru')
            ->assertSee('Belum ada proposal.')
            ->assertSee('Panduan Penelitian');
    }

    public function test_integrated_module_routes_select_their_module_context(): void
    {
        $user = User::create([
            'name' => 'Dosen',
            'role' => 'Dosen',
        ]);

        $this->actingAs($user)
            ->get(route('dosen.pengabdian'))
            ->assertOk()
            ->assertDontSee('class="btn btn-secondary btn-sm d-flex align-items-center shadow-sm"', false)
            ->assertDontSee('class="btn btn-outline-secondary btn-sm d-flex align-items-center shadow-sm"', false)
            ->assertSee('class="nav-link active" id="pengabdian-tab"', false)
            ->assertSee('class="tab-pane fade show active" id="pengabdian-pane"', false);
    }

    public function test_integrated_module_routes_reject_users_without_a_dosen_role(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);

        $this->actingAs($user)
            ->get(route('dosen.penelitian'))
            ->assertForbidden();
    }

    public function test_dashboard_allows_the_matching_role(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }
}
