<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('notifications:dispatch-outbox')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('queue:work', [
    '--stop-when-empty',
    '--max-time' => config('notifications.cron_worker_max_time', 40),
    '--tries' => config('notifications.cron_worker_tries', 3),
    '--timeout' => config('notifications.cron_worker_timeout', 25),
])
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('data:prune-retention')
    ->dailyAt('03:15')
    ->withoutOverlapping(30);
