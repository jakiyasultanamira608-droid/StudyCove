<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/* Assignment deadline reminders (FR-16) */
Schedule::command('assignments:send-reminders')->everySixHours()->withoutOverlapping();
