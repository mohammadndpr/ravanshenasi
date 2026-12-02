<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('about:platform', function () {
    $this->comment('Ravanshenasi online consultation platform');
})->purpose('Display platform information');

Schedule::command('appointments:send-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('appointments:expire-holds')->everyMinute()->withoutOverlapping();
