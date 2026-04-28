<?php
namespace App\Notifications;

use App\Models\EmergencyLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmergencyResponseNotification extends Notification implements ShouldQueue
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
            ->subject("✅ Bantuan Sedang Menuju Lokasi Anda")
            ->greeting("Halo {$notifiable->name},")
            ->line("Laporan darurat Anda telah direspons.")
            ->line("**Petugas:** " . ($this->emergency->handler->name ?? 'Satpam'))
            ->line("**Waktu Respons:** " . $this->emergency->responded_at?->format('d/m/Y H:i:s'))
            ->line('Tetap tenang, bantuan sedang dalam perjalanan.')
            ->action('Lihat Status', url("/emergency/{$this->emergency->id}"));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'         => 'emergency_response',
            'emergency_id' => $this->emergency->id,
            'handler'      => $this->emergency->handler->name ?? null,
            'responded_at' => $this->emergency->responded_at?->toISOString(),
        ];
    }
}