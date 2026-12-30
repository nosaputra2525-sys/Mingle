<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup database harian (butuh cron / Task Scheduler: php artisan schedule:run tiap menit).
\Illuminate\Support\Facades\Schedule::command('mingle:backup')->dailyAt('02:00')->onOneServer()->withoutOverlapping();
