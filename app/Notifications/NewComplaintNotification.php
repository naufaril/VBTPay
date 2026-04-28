<?php
namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewComplaintNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Complaint $complaint) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Keluhan Baru #{$this->complaint->ticket_number}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Ada keluhan baru yang perlu ditangani.")
            ->line("**Tiket:** {$this->complaint->ticket_number}")
            ->line("**Judul:** {$this->complaint->title}")
            ->line("**Kategori:** {$this->complaint->category}")
            ->line("**Prioritas:** {$this->complaint->priority}")
            ->action('Lihat Keluhan', url("/complaints/{$this->complaint->id}"))
            ->line('Segera tangani keluhan ini.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'          => 'new_complaint',
            'complaint_id'  => $this->complaint->id,
            'ticket_number' => $this->complaint->ticket_number,
            'title'         => $this->complaint->title,
            'category'      => $this->complaint->category,
            'priority'      => $this->complaint->priority,
            'from'          => $this->complaint->user->name,
        ];
    }
}