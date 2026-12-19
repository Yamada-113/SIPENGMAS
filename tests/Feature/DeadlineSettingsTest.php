<?php

namespace Tests\Feature;

use App\Models\Deadline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DeadlineSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_save_both_report_deadlines(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->put(route('admin.deadlines.update'), [
                'progress_deadline' => '2026-07-10',
                'final_deadline' => '2026-08-10',
            ])
            ->assertRedirect(route('admin.deadlines.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('deadlines', [
            'type' => Deadline::TYPE_PROGRESS_REPORT,
            'deadline_date' => '2026-07-10 00:00:00',
            'set_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('deadlines', [
            'type' => Deadline::TYPE_FINAL_REPORT,
            'deadline_date' => '2026-08-10 00:00:00',
            'set_by' => $admin->id,
        ]);
        $this->assertDatabaseCount('deadlines', 2);
    }

    public function test_missing_or_past_progress_deadline_is_rejected(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->from(route('admin.deadlines.index'))
            ->put(route('admin.deadlines.update'), [
                'progress_deadline' => '',
                'final_deadline' => '2026-08-10',
            ])
            ->assertRedirect(route('admin.deadlines.index'))
            ->assertSessionHasErrors('progress_deadline');

        $this->actingAs($admin)
            ->from(route('admin.deadlines.index'))
            ->put(route('admin.deadlines.update'), [
                'progress_deadline' => '2026-06-14',
                'final_deadline' => '2026-08-10',
            ])
            ->assertRedirect(route('admin.deadlines.index'))
            ->assertSessionHasErrors('progress_deadline');

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_final_deadline_cannot_precede_progress_deadline(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->from(route('admin.deadlines.index'))
            ->put(route('admin.deadlines.update'), [
                'progress_deadline' => '2026-07-10',
                'final_deadline' => '2026-07-09',
            ])
            ->assertRedirect(route('admin.deadlines.index'))
            ->assertSessionHasErrors('final_deadline');

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_final_deadline_is_required(): void
    {
        Carbon::setTestNow('2026-06-15 08:00:00');
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');

        $this->actingAs($admin)
            ->from(route('admin.deadlines.index'))
            ->put(route('admin.deadlines.update'), [
                'progress_deadline' => '2026-07-10',
                'final_deadline' => '',
            ])
            ->assertRedirect(route('admin.deadlines.index'))
            ->assertSessionHasErrors('final_deadline');

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_non_admin_cannot_view_or_change_report_deadlines(): void
    {
        $user = $this->createUser('Dosen Pengusul', 'Pengusul Biasa');

        $this->actingAs($user)
            ->get(route('admin.deadlines.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('admin.deadlines.update'), [
                'progress_deadline' => now()->addDays(10)->toDateString(),
                'final_deadline' => now()->addDays(20)->toDateString(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('deadlines', 0);
    }

    public function test_deadline_form_displays_saved_dates(): void
    {
        $admin = $this->createUser('Admin', 'Admin SIPENGMAS');
        Deadline::create([
            'type' => Deadline::TYPE_PROGRESS_REPORT,
            'deadline_date' => '2026-07-10',
            'set_by' => $admin->id,
        ]);
        Deadline::create([
            'type' => Deadline::TYPE_FINAL_REPORT,
            'deadline_date' => '2026-08-10',
            'set_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.deadlines.index'))
            ->assertOk()
            ->assertSee('value="2026-07-10"', false)
            ->assertSee('value="2026-08-10"', false);
    }

    private function createUser(string $role, string $name): User
    {
        return User::create([
            'name' => $name,
            'role' => $role,
        ]);
    }
}
