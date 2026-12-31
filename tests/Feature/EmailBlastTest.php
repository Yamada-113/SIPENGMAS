<?php

namespace Tests\Feature;

use App\Jobs\SendEmailBlastJob;
use App\Mail\EmailBlastMail;
use App\Models\Deadline;
use App\Models\EmailBlastLog;
use App\Models\User;
use App\Services\EmailBlastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailBlastTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_trigger_email_blast_and_dynamic_deadline_placeholder_is_rendered(): void
    {
        Queue::fake();
        Mail::fake();

        $admin = User::create([
            'name' => 'Admin FTI',
            'email' => 'admin@fti.test',
            'role' => 'Admin',
            'fakultas' => 'FTI',
        ]);

        User::create([
            'name' => 'Dosen Satu',
            'email' => 'dosen1@fti.test',
            'role' => 'Dosen',
            'fakultas' => 'FTI',
        ]);
        User::create([
            'name' => 'Dosen Dua',
            'email' => 'dosen2@fti.test',
            'role' => 'Dosen Pengusul',
            'fakultas' => 'Fakultas Teknologi Industri',
        ]);
        User::create([
            'name' => 'Dosen Fakultas Lain',
            'email' => 'lain@other.test',
            'role' => 'Dosen',
            'fakultas' => 'FEB',
        ]);

        Deadline::create([
            'type' => Deadline::TYPE_PROPOSAL,
            'deadline_date' => '2026-07-15',
            'set_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->postJson(route('api.admin.email_blast.send'), [
                'subject' => 'Pengingat Tenggat Proposal',
                'body' => 'Halo, tenggat proposal adalah {{tenggat_proposal}}.',
            ])
            ->assertStatus(202);

        $log = EmailBlastLog::firstOrFail();
        $this->assertSame(2, $log->total_recipients);
        $this->assertSame($admin->id, $log->sender_id);
        $this->assertSame('queued', $log->status);

        Queue::assertPushed(SendEmailBlastJob::class, fn ($job) => $job->logId === $log->id);

        // Jalankan job secara langsung untuk memverifikasi isi email.
        (new SendEmailBlastJob($log->id))->handle(app(EmailBlastService::class));

        Mail::assertSent(EmailBlastMail::class, 2);
        Mail::assertSent(EmailBlastMail::class, function (EmailBlastMail $mail): bool {
            return str_contains($mail->bodyContent, '15 Juli 2026')
                && ! str_contains($mail->bodyContent, '{{tenggat_proposal}}');
        });

        $log->refresh();
        $this->assertSame(2, $log->success_count);
        $this->assertSame(0, $log->failed_count);
        $this->assertSame('completed', $log->status);

        $this->actingAs($admin)
            ->getJson(route('api.admin.email_blast.index'))
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_non_admin_cannot_trigger_email_blast(): void
    {
        Queue::fake();

        $dosen = User::create([
            'name' => 'Dosen',
            'email' => 'dosen@fti.test',
            'role' => 'Dosen',
            'fakultas' => 'FTI',
        ]);

        $this->actingAs($dosen)
            ->postJson(route('api.admin.email_blast.send'), [
                'subject' => 'Tes',
                'body' => 'Isi',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('email_blast_logs', 0);
        Queue::assertNothingPushed();
    }
}
