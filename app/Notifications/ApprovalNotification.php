<?php

namespace App\Notifications;

use App\Models\Approval;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApprovalNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Approval $approval,
        public User $actor
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Persetujuan diperlukan',
            'message' => sprintf(
                '%s memproses "%s" (level %d/%d).',
                $this->actor->name,
                $this->approval->subject_label,
                $this->approval->current_level,
                $this->approval->total_level
            ),
            'approval_id' => $this->approval->id,
            'subject_type' => $this->approval->subject_type,
            'subject_id' => $this->approval->subject_id,
            'status' => $this->approval->status,
            'url' => "/approvals/{$this->approval->id}",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Persetujuan diperlukan: '.$this->approval->subject_label)
            ->line("Dokumen: {$this->approval->subject_label}")
            ->line("Level: {$this->approval->current_level} / {$this->approval->total_level}")
            ->line('Silakan proses melalui aplikasi E-Procurement.');
    }
}
