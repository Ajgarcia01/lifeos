<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled work
|--------------------------------------------------------------------------
|
| Run `php artisan schedule:work` locally, or a cron entry calling
| `php artisan schedule:run` every minute in production. Sync jobs are
| queued, so a queue worker must also be running.
|
*/

Schedule::command('google:calendar-sync')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();
