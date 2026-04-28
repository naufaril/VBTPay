<?php
namespace App\Services;

use App\Models\Bill;
use App\Models\User;
use App\Notifications\BillReminderNotification;
use Illuminate\Support\Facades\Http;

class AutoReminderService
{
    public function sendDueDateReminders(): void
    {
        // Tagihan jatuh tempo 3 hari lagi
        $bills = Bill::where('status', 'unpaid')
            ->whereDate('due_date', now()->addDays(3)->toDateString())
            ->with('user')
            ->get();

        foreach ($bills as $bill) {
            $this->sendReminder($bill, 'due_soon');
        }

        // Tagihan yang sudah jatuh tempo (overdue)
        $overdueBills = Bill::where('status', 'unpaid')
            ->whereDate('due_date', '<', now()->toDateString())
            ->with('user')
            ->get();

        foreach ($overdueBills as $bill) {
            $bill->update(['status' => 'overdue']);
            $this->sendReminder($bill, 'overdue');
        }
    }

    private function sendReminder(Bill $bill, string $type): void
    {
        $user = $bill->user;

        // Email
        $user->notify(new BillReminderNotification($bill, $type));

        // WhatsApp
        if ($user->whatsapp_number) {
            $icon = $type === 'overdue' ? '⚠️' : '📋';
            $msg = $type === 'overdue'
                ? "⚠️ *Tagihan TERLAMBAT*\nTagihan {$bill->type} bulan ".date('F', mktime(0,0,0,$bill->billing_month))."\nJumlah: Rp " . number_format($bill->final_amount, 0, ',', '.') . "\nSegera bayar untuk menghindari denda tambahan!"
                : "📋 *Pengingat Tagihan VBTPay*\nTagihan {$bill->type} jatuh tempo " . $bill->due_date->format('d/m/Y') . "\nJumlah: Rp " . number_format($bill->final_amount, 0, ',', '.') . "\nSegera lakukan pembayaran melalui aplikasi.";

            Http::withHeaders(['Authorization' => config('services.whatsapp.token')])
                ->post(config('services.whatsapp.url'), [
                    'target'  => $user->whatsapp_number,
                    'message' => $msg,
                ]);
        }
    }
}