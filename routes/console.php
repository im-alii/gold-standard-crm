<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// VICIdial pushes no webhooks, so live transfer statuses and the
// transfer queue are polled instead — every minute.
Schedule::command('transfers:process-queue')->everyMinute();
