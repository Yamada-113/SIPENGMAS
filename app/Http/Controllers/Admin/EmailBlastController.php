<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendEmailBlastJob;
use App\Models\EmailBlastLog;
use App\Services\EmailBlastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailBlastController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = EmailBlastLog::query()
            ->orderByDesc('id')
            ->get()
            ->map(fn (EmailBlastLog $log): array => [
                'id' => $log->id,
                'sender_id' => $log->sender_id,
                'subject' => $log->subject,
                'body' => $log->body,
                'total_recipients' => $log->total_recipients,
                'success_count' => $log->success_count,
                'failed_count' => $log->failed_count,
                'sent_at' => $log->sent_at?->toDateTimeString(),
                'status' => $log->status,
                'created_at' => $log->created_at?->toDateTimeString(),
            ])
            ->values()
            ->all();

        return response()->json([
            'data' => $logs,
            'total' => count($logs),
        ]);
    }

    public function send(Request $request, EmailBlastService $service): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $recipients = $service->recipients();

        $log = EmailBlastLog::create([
            'sender_id' => $request->user()->id,
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'total_recipients' => $recipients->count(),
            'status' => 'queued',
        ]);

        SendEmailBlastJob::dispatch($log->id);

        return response()->json([
            'message' => 'Email blast dijadwalkan untuk ' . $recipients->count() . ' dosen FTI.',
            'data' => $log,
        ], 202);
    }
}
