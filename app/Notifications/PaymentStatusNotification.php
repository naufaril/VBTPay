<?php
namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isConfirmed = $this->payment->status === 'confirmed';
        $amount      = 'Rp ' . number_format($this->payment->amount, 0, ',', '.');

        return (new MailMessage)
            ->subject($isConfirmed ? "✅ Pembayaran Dikonfirmasi" : "❌ Pembayaran Ditolak")
            ->greeting("Halo {$notifiable->name},")
            ->line($isConfirmed
                ? "Pembayaran Anda telah dikonfirmasi oleh bendahara."
                : "Pembayaran Anda ditolak. Silakan upload ulang bukti yang valid.")
            ->line("**Jumlah:** {$amount}")
            ->line("**Metode:** " . ucfirst($this->payment->method))
            ->when($this->payment->notes, fn($mail) =>
                $mail->line("**Catatan:** {$this->payment->notes}")
            )
            ->action('Lihat Detail', url("/payments/{$this->payment->id}"))
            ->line('Terima kasih telah menggunakan VBTPay.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'payment_status',
            'payment_id' => $this->payment->id,
            'status'     => $this->payment->status,
            'amount'     => $this->payment->amount,
            'bill_type'  => $this->payment->bill->type ?? null,
        ];
    }
}