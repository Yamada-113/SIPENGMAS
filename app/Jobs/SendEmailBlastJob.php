<?php

namespace App\Jobs;

use App\Mail\EmailBlastMail;
use App\Models\EmailBlastLog;
use App\Services\EmailBlastService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEmailBlastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $logId)
    {
    }

    public function handle(EmailBlastService $service): void
    {
        $log = EmailBlastLog::query()->find($this->logId);
        if (! $log) {
            return;
        }

        $subject = $service->renderPlaceholders($log->subject);
        $body = $service->renderPlaceholders($log->body);
        $recipients = $service->recipients();

        $success = 0;
        $failed = 0;

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient->email)->send(new EmailBlastMail($subject, $body));
                $success++;
            } catch (Throwable) {
                $failed++;
            }
        }

        $log->update([
            'total_recipients' => $recipients->count(),
            'success_count' => $success,
            'failed_count' => $failed,
            'sent_at' => now(),
            'status' => match (true) {
                $failed === 0 => 'completed',
                $success > 0 => 'partial',
                default => 'failed',
            },
        ]);
    }
}
