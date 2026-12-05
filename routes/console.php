<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Scheduled housekeeping. Locally run `php artisan schedule:work`; on a server
| add one cron entry: * * * * * php /path/to/artisan schedule:run
*/
Schedule::command('lessons:send-reminders')->hourly()->withoutOverlapping();
Schedule::command('lessons:expire-requests')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('activity:prune')->dailyAt('03:00');
