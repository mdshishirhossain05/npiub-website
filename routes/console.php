<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Trim the activity log so it cannot grow without bound on shared hosting.
// Requires the host's cron to run `php artisan schedule:run` every minute; if
// it is not set up the log simply keeps more history than intended, which is
// the safe direction to fail in.
Schedule::command('activitylog:clean --force')->dailyAt('03:15');
