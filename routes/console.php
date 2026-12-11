<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Everything here needs the scheduler. On the server, one cron line (cPanel > Cron Jobs, every minute):
//   * * * * * cd /path/to/SAC && php artisan schedule:run >> /dev/null 2>&1
// Locally: php artisan schedule:work

// Queued jobs: push notifications to riders' phones (SendNotificationPush) and Strava uploads that Strava is
// still processing (FinishStravaUpload). Without this nothing reaches the phones: the inbox fills, no push goes.
// Each minute: work the queue until it is empty (at most 55 s, so runs never overlap), then stop. A host with
// a real worker (Supervisor: php artisan queue:work) can drop this line.
Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=1')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();

// Rider app tokens last 1 year; delete the ones that ran out.
Schedule::command('sanctum:prune-expired --hours=24')->daily();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
