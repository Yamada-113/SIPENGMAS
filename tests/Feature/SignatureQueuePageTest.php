<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SignatureQueuePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_wakil_dekan_can_open_the_signature_queue_page(): void
    {
        $this->withoutVite();
        $wakilDekan = $this->createUser('Wakil Dekan 3');

        $this->actingAs($wakilDekan)
            ->get(route('wakil_dekan3.signature_queue'))
            ->assertOk()
            ->assertSee('Antrean Pengesahan')
            ->assertSee('Ketua Pengusul')
            ->assertSee('Judul Proposal')
            ->assertSee('Jalur Kegiatan')
            ->assertSee('Penanda Tangan')
            ->assertSee('api\\/antrian-pengesahan', false)
            ->assertSee('@media (max-width: 575.98px)', false);

        $this->get(route('wakil_dekan3.dashboard'))
            ->assertOk()
            ->assertSee('Antrean Pengesahan')
            ->assertSee(route('wakil_dekan3.signature_queue'))
            ->assertSee('Pemantauan Laporan Kegiatan')
            ->assertSee(route('pemantauan_laporan_kegiatan.index'));
    }

    public function test_non_wakil_dekan_cannot_open_the_signature_queue_page(): void
    {
        $admin = $this->createUser('Admin');

        $this->actingAs($admin)
            ->get(route('wakil_dekan3.signature_queue'))
            ->assertForbidden();
    }

    public function test_wakil_dekan_penelitian_can_open_the_signature_queue_page(): void
    {
        $this->withoutVite();
        $wakilDekanPenelitian = $this->createUser('Wakil Dekan Penelitian');

        $this->actingAs($wakilDekanPenelitian)
            ->get(route('wakil_dekan3.signature_queue'))
            ->assertOk()
            ->assertSee('Wakil Dekan Penelitian')
            ->assertSee('Antrean Pengesahan')
            ->assertSee('Proposal jalur Penelitian yang sudah Didanai dan menunggu pengesahan.');

        $this->get(route('wakil_dekan3.dashboard'))
            ->assertOk()
            ->assertSee('Pemantauan Laporan Kegiatan')
            ->assertSee(route('pemantauan_laporan_kegiatan.index'));
    }

    public function test_guest_must_sign_in_to_open_the_signature_queue_page(): void
    {
        $this->get(route('wakil_dekan3.signature_queue'))
            ->assertRedirect(route('login'));
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => $role,
            'role' => $role,
        ]);
    }
}
