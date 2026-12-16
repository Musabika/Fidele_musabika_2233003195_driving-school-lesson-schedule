<?php

use App\Models\User;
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

/*
| Loads the demo accounts and lessons, but only into an empty database.
| Run automatically when the production container starts (docker/start.sh).
*/
Artisan::command('app:seed-demo', function () {
    if (User::query()->exists()) {
        $this->components->info('Users already exist - demo data not loaded.');

        return;
    }

    $this->call('db:seed', ['--force' => true]);
    $this->components->info('Demo data loaded.');
})->purpose('Load the demo data into an empty database');

