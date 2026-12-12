<?php

use App\Repositories\Admin\ServerToolsRepository;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Everything here needs the scheduler. On the server, ONE cron line (cPanel > Cron Jobs, every minute), with the
// full path of PHP 8.4 (plain "php" in cron is often an older PHP, and Laravel then stops at once). Admin > Server
// tools shows the exact line for this server:
//   * * * * * cd /path/to/SAC && /opt/cpanel/ea-php84/root/usr/bin/php artisan schedule:run > storage/logs/cron.log 2>&1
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

// Database backup every night at 02:30, keeps the newest 14 (storage/app/private/backups; admin: Server tools).
Schedule::command('sac:backup')->dailyAt('02:30')->withoutOverlapping();

// Heartbeat: Server tools shows "scheduler running" when this ran in the last 3 minutes.
Schedule::call(function () {
    Cache::forever(ServerToolsRepository::HEARTBEAT_KEY, now()->timestamp);
    Cache::forever(ServerToolsRepository::HEARTBEAT_KEY . ':php', PHP_VERSION);
})
    ->everyMinute()
    ->name('scheduler-heartbeat');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
