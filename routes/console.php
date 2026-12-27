<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('toda:send-franchise-expiry-reminders')
    ->dailyAt('01:00')
    ->timezone('Asia/Manila')
    ->withoutOverlapping();

Schedule::command('toda:sync-semaphore-statuses')
    ->hourly()
    ->timezone('Asia/Manila')
    ->withoutOverlapping();
