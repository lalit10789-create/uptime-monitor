<?php

use Illuminate\Support\Facades\Schedule;

/**
 * Schedule the website monitor to run every 15 minutes.
 *
 * The withoutOverlapping() guard prevents a new run starting if the previous
 * dispatch loop hasn't finished (important at scale with many websites).
 *
 * runInBackground() means the scheduler process itself is not blocked.
 */
Schedule::command('monitor:check-all')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/monitor.log'));
