<?php
use Illuminate\Support\Facades\Schedule;

Schedule::job(new \App\Jobs\SendBillReminders)->dailyAt('08:00');
Schedule::job(new \App\Jobs\GenerateMonthlyBills)->monthlyOn(1, '00:05');