<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DeadlineReminderNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly array $payload)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->payload['title'] ?? 'Pengingat Tenggat',
            'message' => $this->payload['message'] ?? 'Tenggat kegiatan sudah dekat.',
            'pesan' => $this->payload['pesan'] ?? ($this->payload['message'] ?? 'Tenggat kegiatan sudah dekat.'),
            'deadline_id' => $this->payload['deadline_id'] ?? null,
            'deadline_type' => $this->payload['deadline_type'] ?? null,
            'type' => $this->payload['deadline_type'] ?? null,
            'deadline_date' => $this->payload['deadline_date'] ?? null,
            'tanggal_tenggat' => $this->payload['tanggal_tenggat'] ?? ($this->payload['deadline_date'] ?? null),
            'days_left' => $this->payload['days_left'] ?? null,
            'hari_tersisa' => $this->payload['hari_tersisa'] ?? ($this->payload['days_left'] ?? null),
            'reminder_day' => $this->payload['reminder_day'] ?? null,
            'proposal_id' => $this->payload['proposal_id'] ?? null,
            'announcement_id' => $this->payload['announcement_id'] ?? null,
            'url' => $this->payload['url'] ?? '#',
            'icon' => $this->payload['icon'] ?? 'far fa-clock',
            'reminder_key' => $this->payload['reminder_key'] ?? null,
        ];
    }
}
