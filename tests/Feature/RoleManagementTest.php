<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_role_with_permissions_and_see_it_in_the_list(): void
    {
        $admin = $this->createUser('Admin');

        $this->actingAs($admin)
            ->get(route('admin.roles.page'))
            ->assertOk()
            ->assertSee('Tambah Role')
            ->assertSee('name="hak_akses[]"', false);

        $this->actingAs($admin)
            ->postJson(route('api.roles.store'), [
                'nama' => 'Operator Rekap',
                'hak_akses' => ['lihat_rekap', 'verifikasi_proposal'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Operator Rekap')
            ->assertJsonPath('data.hak_akses.0', 'lihat_rekap');

        $this->actingAs($admin)
            ->getJson(route('api.roles.index'))
            ->assertOk()
            ->assertJsonFragment([
                'nama' => 'Operator Rekap',
                'hak_akses' => ['lihat_rekap', 'verifikasi_proposal'],
            ]);

        $this->assertDatabaseHas('roles', ['nama' => 'Operator Rekap']);
    }

    public function test_empty_and_duplicate_role_names_are_rejected_without_saving(): void
    {
        $admin = $this->createUser('Admin');
        Role::create(['nama' => 'Reviewer Tambahan', 'hak_akses' => []]);

        foreach ([
            ['', 'Nama role wajib diisi.'],
            ['Reviewer Tambahan', 'Nama role sudah ada.'],
        ] as [$name, $message]) {
            $this->actingAs($admin)
                ->postJson(route('api.roles.store'), ['nama' => $name, 'hak_akses' => []])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('nama')
                ->assertJsonPath('errors.nama.0', $message);
        }

        $this->assertDatabaseCount('roles', 1);
    }

    public function test_non_admin_cannot_open_role_page_or_create_a_role(): void
    {
        $this->actingAs($this->createUser('Dosen Pengusul'))
            ->get(route('admin.roles.page'))
            ->assertForbidden();

        $this->actingAs($this->createUser('Dosen Pengusul'))
            ->postJson(route('api.roles.store'), ['nama' => 'Tidak Diizinkan'])
            ->assertForbidden();

        $this->assertDatabaseCount('roles', 0);
    }

    private function createUser(string $role): User
    {
        return User::create(['name' => $role, 'role' => $role]);
    }
}
