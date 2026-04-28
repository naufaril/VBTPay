<?php
namespace App\Jobs;

use App\Services\AutoReminderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBillReminders implements ShouldQueue
{
    use Queueable;

    public function handle(AutoReminderService $service): void
    {
        $service->sendDueDateReminders();
    }
}