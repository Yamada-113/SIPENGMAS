<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Models\Deadline;
use App\Models\Proposal;
use App\Models\User;
use App\Notifications\DeadlineReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class RemindDeadlines extends Command
{
    protected $signature = 'deadlines:remind';

    protected $description = 'Kirim pengingat notifikasi untuk tenggat kegiatan yang mendekati batas waktu';

    protected $aliases = [
        'deadline:remind',
        'deadline:reminder',
        'deadline:send-reminder',
        'deadlines:send-reminder',
        'deadlines:send-reminders',
        'tenggat:remind',
        'tenggat:reminder',
        'pengingat:tenggat',
        'pengingat:deadline',
        'reminder:deadline',
        'reminder:deadlines',
        'reminder:tenggat',
    ];

    public function handle(): int
    {
        $today = Carbon::today();
        $reminderDays = $this->reminderDays();
        $sent = 0;
        $skipped = 0;

        if ($reminderDays === []) {
            $this->info('Tidak ada konfigurasi hari pengingat tenggat.');
            return self::SUCCESS;
        }

        $deadlines = Deadline::query()
            ->with('announcement')
            ->orderBy('id')
            ->get();

        foreach ($deadlines as $deadline) {
            $deadlineDate = Carbon::parse($deadline->deadline_date)->startOfDay();
            $daysLeft = (int) $today->diffInDays($deadlineDate, false);

            if (! in_array($daysLeft, $reminderDays, true)) {
                continue;
            }

            if ($deadline->type === Deadline::TYPE_PROPOSAL) {
                [$currentSent, $currentSkipped] = $this->remindProposalDeadline($deadline, $deadlineDate, $daysLeft);
            } else {
                [$currentSent, $currentSkipped] = $this->remindReportDeadline($deadline, $deadlineDate, $daysLeft);
            }

            $sent += $currentSent;
            $skipped += $currentSkipped;
        }

        $this->info("Pengingat tenggat dikirim: {$sent}, dilewati (duplikat): {$skipped}.");

        return self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function remindReportDeadline(Deadline $deadline, Carbon $deadlineDate, int $daysLeft): array
    {
        $sent = 0;
        $skipped = 0;

        $proposals = Proposal::query()
            ->with(['user', 'identitas'])
            ->withCount('progressReports')
            ->where('status_keputusan', 'Didanai')
            ->orderBy('id')
            ->get();

        foreach ($proposals as $proposal) {
            if (! $proposal->user) {
                continue;
            }

            $completed = $deadline->type === Deadline::TYPE_PROGRESS_REPORT
                ? (int) $proposal->progress_reports_count > 0
                : $proposal->activity_completed_at !== null;

            if ($completed) {
                continue;
            }

            $key = implode(':', [
                'deadline',
                $deadline->id,
                $deadline->type,
                $deadlineDate->toDateString(),
                'h'.$daysLeft,
                'proposal',
                $proposal->id,
                'user',
                $proposal->user->id,
            ]);

            if ($this->alreadySent($proposal->user, $key)) {
                $skipped++;
                continue;
            }

            $label = Deadline::labelFor($deadline->type);
            $judul = $proposal->identitas?->judul ?: 'Kegiatan #'.$proposal->id;
            $message = "Tenggat {$label} tinggal {$daysLeft} hari lagi ({$deadlineDate->toDateString()}) untuk kegiatan \"{$judul}\". Segera selesaikan kewajiban Anda.";

            $proposal->user->notify(new DeadlineReminderNotification([
                'title' => "Pengingat Tenggat {$label}",
                'message' => $message,
                'pesan' => $message,
                'deadline_id' => $deadline->id,
                'deadline_type' => $deadline->type,
                'deadline_date' => $deadlineDate->toDateString(),
                'days_left' => $daysLeft,
                'reminder_day' => $daysLeft,
                'proposal_id' => $proposal->id,
                'url' => route('dosen.detail_proposal', $proposal->id),
                'icon' => 'far fa-clock',
                'reminder_key' => $key,
            ]));

            $sent++;
        }

        return [$sent, $skipped];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function remindProposalDeadline(Deadline $deadline, Carbon $deadlineDate, int $daysLeft): array
    {
        $sent = 0;
        $skipped = 0;
        $announcement = $deadline->announcement;

        if (! $announcement) {
            return [0, 0];
        }

        $users = User::query()
            ->whereIn('role', ['Dosen', 'Dosen Pengusul'])
            ->orderBy('id')
            ->get();

        foreach ($users as $user) {
            if ($this->hasSubmittedProposal($user, $announcement)) {
                continue;
            }

            $key = implode(':', [
                'deadline',
                $deadline->id,
                $deadline->type,
                $deadlineDate->toDateString(),
                'h'.$daysLeft,
                'announcement',
                $announcement->id,
                'user',
                $user->id,
            ]);

            if ($this->alreadySent($user, $key)) {
                $skipped++;
                continue;
            }

            $message = "Tenggat pengajuan proposal \"{$announcement->title}\" tinggal {$daysLeft} hari lagi ({$deadlineDate->toDateString()}). Segera ajukan proposal Anda.";

            $user->notify(new DeadlineReminderNotification([
                'title' => 'Pengingat Tenggat Pengajuan Proposal',
                'message' => $message,
                'pesan' => $message,
                'deadline_id' => $deadline->id,
                'deadline_type' => $deadline->type,
                'deadline_date' => $deadlineDate->toDateString(),
                'days_left' => $daysLeft,
                'reminder_day' => $daysLeft,
                'announcement_id' => $announcement->id,
                'url' => $announcement->kategori === 'Penelitian'
                    ? route('dosen.call_penelitian')
                    : route('dosen.call_pengabdian'),
                'icon' => 'far fa-clock',
                'reminder_key' => $key,
            ]));

            $sent++;
        }

        return [$sent, $skipped];
    }

    private function alreadySent(User $user, string $key): bool
    {
        return $user->notifications()
            ->where('type', DeadlineReminderNotification::class)
            ->get()
            ->contains(fn ($notification): bool => ($notification->data['reminder_key'] ?? null) === $key);
    }

    private function hasSubmittedProposal(User $user, Announcement $announcement): bool
    {
        return Proposal::query()
            ->where('user_id', $user->id)
            ->where(function ($query): void {
                $query->whereNotNull('submitted_at')
                    ->orWhere('status_progress', '>=', 1);
            })
            ->when($announcement->kategori, fn ($query) => $query->where('kategori', $announcement->kategori))
            ->exists();
    }

    /**
     * @return array<int, int>
     */
    private function reminderDays(): array
    {
        $configured = config('sipengmas.deadline_reminder_days');
        if ($configured === null) {
            $configured = config('sipengmas.reminder_days', [7, 3, 1]);
        }

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (! is_array($configured)) {
            $configured = [7, 3, 1];
        }

        return collect($configured)
            ->map(fn ($day): int => (int) $day)
            ->filter(fn (int $day): bool => $day >= 0)
            ->unique()
            ->values()
            ->all();
    }
}
