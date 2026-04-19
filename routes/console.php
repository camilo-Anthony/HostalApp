<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('reservations:cancel-unpaid')->hourly();
Schedule::command('stays:check-late-checkout')->hourly();
Schedule::command('db:backup')->dailyAt('02:00');
