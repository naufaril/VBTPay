<?php
namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ComplaintStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Complaint $complaint) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $statusLabel = match($this->complaint->status) {
            'in_progress' => 'Sedang Diproses',
            'resolved'    => 'Telah Diselesaikan',
            'closed'      => 'Ditutup',
            default       => ucfirst($this->complaint->status),
        };

        return (new MailMessage)
            ->subject("Update Keluhan #{$this->complaint->ticket_number}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Status keluhan Anda telah diperbarui.")
            ->line("**Tiket:** {$this->complaint->ticket_number}")
            ->line("**Judul:** {$this->complaint->title}")
            ->line("**Status Baru:** {$statusLabel}")
            ->action('Lihat Detail', url("/complaints/{$this->complaint->id}"))
            ->line('Terima kasih telah menggunakan VBTPay.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'          => 'complaint_status',
            'complaint_id'  => $this->complaint->id,
            'ticket_number' => $this->complaint->ticket_number,
            'status'        => $this->complaint->status,
        ];
    }
}