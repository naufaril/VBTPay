<?php
namespace App\Notifications;

use App\Models\Bill;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BillReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Bill $bill,
        public string $reminderType = 'due_soon'
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isOverdue = $this->reminderType === 'overdue';
        $amount    = 'Rp ' . number_format($this->bill->final_amount, 0, ',', '.');

        return (new MailMessage)
            ->subject($isOverdue ? "⚠️ Tagihan Terlambat - VBTPay" : "📋 Pengingat Tagihan - VBTPay")
            ->greeting("Halo {$notifiable->name},")
            ->line($isOverdue
                ? "Tagihan Anda sudah melewati jatuh tempo!"
                : "Tagihan Anda akan jatuh tempo dalam 3 hari.")
            ->line("**Jenis:** " . ucfirst($this->bill->type))
            ->line("**Jumlah:** {$amount}")
            ->line("**Jatuh Tempo:** " . $this->bill->due_date->format('d/m/Y'))
            ->action('Bayar Sekarang', url("/bills/{$this->bill->id}"))
            ->line($isOverdue
                ? 'Segera bayar untuk menghindari denda tambahan.'
                : 'Segera lakukan pembayaran sebelum jatuh tempo.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'          => 'bill_reminder',
            'reminder_type' => $this->reminderType,
            'bill_id'       => $this->bill->id,
            'bill_type'     => $this->bill->type,
            'amount'        => $this->bill->final_amount,
            'due_date'      => $this->bill->due_date->toDateString(),
        ];
    }
}