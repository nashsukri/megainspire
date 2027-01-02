<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Each person is looked at once a day, at 8 am; the later runs catch up when the server was busy or down.
Schedule::command('inspireone:bill-reminders')->cron('0 8-20 * * *');
