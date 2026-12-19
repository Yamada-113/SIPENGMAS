<?php

namespace Tests\Feature;

use App\Models\Skala;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkemaCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'role' => 'Admin',
        ]);
    }

    public function test_admin_cannot_create_a_duplicate_skema_name(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas A',
            'nama' => 'Skema yang sama',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.customization.skema'))
            ->post(route('admin.customization.skema.store'), [
                'skala_id' => $skala->id,
                'label_dropdown' => 'Fakultas B',
                'nama' => 'Skema yang sama',
            ])
            ->assertSessionHasErrorsIn('storeSkema', 'nama');

        $this->assertSame(1, Skema::where('nama', 'Skema yang sama')->count());
    }

    public function test_admin_cannot_rename_skema_to_an_existing_name(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        $first = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas A',
            'nama' => 'Skema pertama',
            'is_active' => true,
        ]);
        Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas B',
            'nama' => 'Skema kedua',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.customization.skema'))
            ->put(route('admin.customization.skema.update', $first->id), [
                'label_dropdown' => 'Fakultas A',
                'nama' => 'Skema kedua',
                'is_active' => 1,
                'editing_skema_id' => $first->id,
            ])
            ->assertSessionHasErrorsIn('updateSkema', 'nama');

        $this->assertSame('Skema pertama', $first->refresh()->nama);
    }

    public function test_admin_can_deactivate_a_skema(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        $skema = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas A',
            'nama' => 'Skema aktif',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.customization.skema.update', $skema->id), [
                'label_dropdown' => 'Fakultas A',
                'nama' => 'Skema aktif',
                'pagu_maksimum' => 15000000,
                'is_active' => 0,
                'editing_skema_id' => $skema->id,
            ])
            ->assertSessionHas('success');

        $this->assertFalse($skema->refresh()->is_active);
    }

    public function test_admin_can_set_and_update_a_skema_budget_limit(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.customization.skema.store'), [
                'skala_id' => $skala->id,
                'label_dropdown' => 'Fakultas A',
                'nama' => 'Skema dengan pagu',
                'pagu_maksimum' => '25000000',
            ])
            ->assertSessionHas('success');

        $skema = Skema::where('nama', 'Skema dengan pagu')->firstOrFail();
        $this->assertSame(25000000, $skema->pagu_maksimum);

        $this->actingAs($admin)
            ->put(route('admin.customization.skema.update', $skema->id), [
                'label_dropdown' => 'Fakultas A',
                'nama' => 'Skema dengan pagu',
                'pagu_maksimum' => '30000000',
                'is_active' => 1,
            ])
            ->assertSessionHas('success');

        $this->assertSame(30000000, $skema->refresh()->pagu_maksimum);
    }

    public function test_admin_skema_page_shows_budget_inputs_for_create_and_edit(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas A',
            'nama' => 'Skema pagu',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.customization.skema'))
            ->assertOk()
            ->assertSee('Pagu Maksimum (Rupiah)')
            ->assertSee('type="text"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('rupiah-input', false)
            ->assertSee('name="pagu_maksimum"', false);

        $this->assertSame(2, substr_count($response->getContent(), 'name="pagu_maksimum"'));
    }

    public function test_admin_can_save_budget_typed_with_thousand_separators(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        $skema = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas A',
            'nama' => 'Skema pagu bertitik',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.customization.skema.update', $skema->id), [
                'label_dropdown' => 'Fakultas A',
                'nama' => 'Skema pagu bertitik',
                'pagu_maksimum' => '25.000.000',
                'is_active' => 1,
            ])
            ->assertSessionHas('success');

        $this->assertSame(25000000, $skema->refresh()->pagu_maksimum);

        $this->actingAs($admin)
            ->post(route('admin.customization.skema.store'), [
                'skala_id' => $skala->id,
                'label_dropdown' => 'Fakultas B',
                'nama' => 'Skema pagu bertitik baru',
                'pagu_maksimum' => '30.000.000',
            ])
            ->assertSessionHas('success');

        $this->assertSame(
            30000000,
            Skema::where('nama', 'Skema pagu bertitik baru')->firstOrFail()->pagu_maksimum
        );
    }

    public function test_admin_cannot_set_a_non_positive_or_non_integer_skema_budget_limit(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        $skema = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas A',
            'nama' => 'Skema pagu',
            'is_active' => true,
        ]);

        foreach (['-1', '0', 'bukan angka', '1.5'] as $invalidBudget) {
            $this->actingAs($admin)
                ->put(route('admin.customization.skema.update', $skema->id), [
                    'label_dropdown' => 'Fakultas A',
                    'nama' => 'Skema pagu',
                    'pagu_maksimum' => $invalidBudget,
                    'is_active' => 1,
                ])
                ->assertSessionHasErrorsIn('updateSkema', 'pagu_maksimum');
        }

        $this->assertSame(10000000, $skema->refresh()->pagu_maksimum);
    }

    public function test_non_admin_cannot_update_skema_budget_limit(): void
    {
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        $skema = Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas A',
            'nama' => 'Skema pagu',
            'is_active' => true,
        ]);
        $nonAdmin = User::create([
            'name' => 'Dosen',
            'role' => 'Dosen',
        ]);

        $this->actingAs($nonAdmin)
            ->put(route('admin.customization.skema.update', $skema->id), [
                'label_dropdown' => 'Fakultas A',
                'nama' => 'Skema pagu',
                'pagu_maksimum' => 20000000,
                'is_active' => 1,
            ])
            ->assertForbidden();

        $this->assertSame(10000000, $skema->refresh()->pagu_maksimum);
    }

    public function test_admin_receives_success_notifications_after_skema_changes(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);

        $this->actingAs($admin)
            ->from(route('admin.customization.skema'))
            ->followingRedirects()
            ->post(route('admin.customization.skema.store'), [
                'skala_id' => $skala->id,
                'label_dropdown' => 'Fakultas A',
                'nama' => 'Skema baru',
                'pagu_maksimum' => 15000000,
            ])
            ->assertOk()
            ->assertSee('Skema Berhasil Ditambahkan');

        $skema = Skema::where('nama', 'Skema baru')->firstOrFail();
        $this->actingAs($admin)
            ->from(route('admin.customization.skema'))
            ->followingRedirects()
            ->delete(route('admin.customization.skema.delete', $skema->id))
            ->assertOk()
            ->assertSee('Skema berhasil dihapus');
    }

    public function test_form_displays_validation_error_for_duplicate_skema_name(): void
    {
        $admin = $this->admin();
        $skala = Skala::create(['nama' => 'Prodi', 'is_active' => true]);
        Skema::create([
            'skala_id' => $skala->id,
            'label_dropdown' => 'Fakultas A',
            'nama' => 'Skema sama',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.customization.skema'))
            ->followingRedirects()
            ->post(route('admin.customization.skema.store'), [
                'skala_id' => $skala->id,
                'label_dropdown' => 'Fakultas B',
                'nama' => 'Skema sama',
            ])
            ->assertOk()
            ->assertSee('Nama skema ini sudah ada.');
    }
}
