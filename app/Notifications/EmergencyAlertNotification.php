<?php
namespace App\Notifications;

use App\Models\EmergencyLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmergencyAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public EmergencyLog $emergency) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("🚨 DARURAT - VBTPay")
            ->greeting("Halo {$notifiable->name},")
            ->line("Ada laporan keadaan darurat!")
            ->line("**Dari:** {$this->emergency->user->name}")
            ->line("**Blok:** {$this->emergency->user->block_number}/{$this->emergency->user->house_number}")
            ->line("**Jenis:** " . strtoupper($this->emergency->type))
            ->line("**Lokasi:** {$this->emergency->location_desc}")
            ->line("**Waktu:** " . $this->emergency->created_at->format('d/m/Y H:i:s'))
            ->action('Lihat Detail', url("/emergency/{$this->emergency->id}"))
            ->line('Segera ambil tindakan!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'         => 'emergency_alert',
            'emergency_id' => $this->emergency->id,
            'from'         => $this->emergency->user->name,
            'emergency_type' => $this->emergency->type,
            'location'     => $this->emergency->location_desc,
        ];
    }
}