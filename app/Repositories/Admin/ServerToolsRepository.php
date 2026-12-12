<?php

namespace App\Repositories\Admin;

use App\Models\Notification;
use App\Models\Rider;
use App\Models\RiderDevice;
use App\Support\ActivityLogger;
use App\Support\Push\FcmPushSender;
use App\Support\Push\PushSender;
use App\Support\Server\DatabaseBackup;
use App\Support\Server\LogReader;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Server tools for super admins: database backups, a fixed list of artisan commands, queued and failed jobs, and the
 * app's log files. Nothing here runs a command the admin types: only the keys of COMMANDS.
 */
class ServerToolsRepository
{
    /** Cache key the scheduler writes every minute (routes/console.php): shows whether the cron job runs. */
    public const HEARTBEAT_KEY = 'scheduler_heartbeat';

    /** Backups the daily schedule and the "Back up now" button keep. */
    public const KEEP_BACKUPS = 14;

    /**
     * key => [artisan command, options, group, needs confirmation]. Labels and hints: admin.server.commands.<key>.
     * Keys use "_" so they can be lang keys.
     */
    public const COMMANDS = [
        'optimize' => ['optimize', [], 'cache', false],
        'optimize_clear' => ['optimize:clear', [], 'cache', false],
        'cache_clear' => ['cache:clear', [], 'cache', false],
        'config_clear' => ['config:clear', [], 'cache', false],
        'route_clear' => ['route:clear', [], 'cache', false],
        'view_clear' => ['view:clear', [], 'cache', false],
        'queue_work' => ['queue:work', ['--stop-when-empty' => true, '--max-time' => 50, '--tries' => 1], 'queue', false],
        'queue_restart' => ['queue:restart', [], 'queue', false],
        'migrate_status' => ['migrate:status', [], 'database', false],
        'migrate' => ['migrate', ['--force' => true], 'database', true],
        'storage_link' => ['storage:link', [], 'maintenance', false],
        'prune_tokens' => ['sanctum:prune-expired', ['--hours' => 24], 'maintenance', false],
        'schedule_list' => ['schedule:list', [], 'maintenance', false],
        'about' => ['about', [], 'maintenance', false],
    ];

    /** @return array{success: bool, message: string, output?: string} */
    public function runCommand(string $key): array
    {
        if (!isset(self::COMMANDS[$key])) {
            return ['success' => false, 'message' => __('admin.server.unknown_command')];
        }
        [$command, $options] = self::COMMANDS[$key];

        try {
            @set_time_limit(120);
            $code = Artisan::call($command, $options);
            $output = trim(Artisan::output());

            ActivityLogger::log('server_command', "Ran \"php artisan {$command}\" from Server tools", null, ['exit_code' => $code], null, 'system');

            return [
                'success' => $code === 0,
                'message' => __($code === 0 ? 'admin.server.command_done' : 'admin.server.command_failed', ['command' => $command]),
                'output' => Str::limit($output !== '' ? $output : __('admin.server.no_output'), 20000),
            ];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.server.command_failed', ['command' => $command]), 'output' => Str::limit($e->getMessage(), 2000)];
        }
    }

    public function overview(): array
    {
        $heartbeat = Cache::get(self::HEARTBEAT_KEY);
        $backups = DatabaseBackup::all();

        return [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'env' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'timezone' => config('app.timezone'),
            'db_driver' => DB::connection()->getDriverName(),
            'db_ok' => $this->databaseOk(),
            'db_size' => $this->databaseSize(),
            'queue' => config('queue.default'),
            'cache' => config('cache.default'),
            'sms' => config('services.sms.driver'),
            'push' => config('services.push.driver'),
            'config_cached' => app()->configurationIsCached(),
            'routes_cached' => app()->routesAreCached(),
            'storage_linked' => is_link(public_path('storage')) || is_dir(public_path('storage')),
            'disk_free' => ($free = @disk_free_space(base_path())) !== false ? (int) $free : null,
            'scheduler_at' => $heartbeat ? \Illuminate\Support\Carbon::createFromTimestamp($heartbeat) : null,
            'scheduler_ok' => $heartbeat && now()->timestamp - $heartbeat < 180,
            'scheduler_php' => Cache::get(self::HEARTBEAT_KEY . ':php'),
            'cron_line' => self::cronLine(),
            'cron_log' => self::cronLog(),
            'last_backup' => $backups[0] ?? null,
        ];
    }

    /** Where the cron job writes the scheduler's output (the last run only), shown when the scheduler is not running. */
    public const CRON_LOG = 'storage/logs/cron.log';

    /**
     * The cron line for this server: the full path of the PHP CLI of the same version as the website (on cPanel
     * plain "php" in cron is often another, older PHP), and the output in storage/logs/cron.log instead of /dev/null.
     */
    public static function cronLine(): string
    {
        return '* * * * * cd ' . base_path() . ' && ' . self::phpCli() . ' artisan schedule:run > ' . self::CRON_LOG . ' 2>&1';
    }

    /** Best guess at the PHP CLI binary matching the PHP that serves the site. */
    public static function phpCli(): string
    {
        $binary = PHP_BINARY;
        $version = PHP_MAJOR_VERSION . PHP_MINOR_VERSION; // 84

        if (preg_match('#^(/opt/cpanel/ea-php\d+)/#', $binary, $m)) {
            return $m[1] . '/root/usr/bin/php';
        }
        if (preg_match('#^(/opt/alt/php\d+)/#', $binary, $m)) { // CloudLinux alt-php
            return $m[1] . '/usr/bin/php';
        }
        if (PHP_SAPI === 'cli' && $binary !== '') {
            return $binary;
        }
        if ($binary !== '' && preg_match('#/s?bin/php-fpm[\d.]*$|/s?bin/php-cgi[\d.]*$#', $binary)) {
            return preg_replace('#/s?bin/php-(fpm|cgi)[\d.]*$#', '/bin/php', $binary);
        }
        if (is_file("/opt/cpanel/ea-php{$version}/root/usr/bin/php")) {
            return "/opt/cpanel/ea-php{$version}/root/usr/bin/php";
        }

        return "/usr/local/bin/ea-php{$version}";
    }

    /** @return array{at: \Illuminate\Support\Carbon, lines: list<string>}|null the last cron run's output */
    public static function cronLog(): ?array
    {
        $path = base_path(self::CRON_LOG);
        if (!is_file($path)) {
            return null;
        }
        $lines = array_slice(array_values(array_filter(array_map('rtrim', (array) @file($path)), fn($l) => $l !== '')), -15);

        return ['at' => \Illuminate\Support\Carbon::createFromTimestamp((int) filemtime($path)), 'lines' => $lines];
    }

    private function databaseOk(): bool
    {
        try {
            DB::select('SELECT 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function databaseSize(): ?int
    {
        try {
            if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                return (int) DB::selectOne(
                    'SELECT SUM(data_length + index_length) AS size FROM information_schema.tables WHERE table_schema = DATABASE()'
                )->size;
            }
        } catch (Throwable) {
        }

        return null;
    }

    // ---- Push notifications ----------------------------------------------------------------------------------

    /**
     * Why a push may not reach phones: the driver, the Firebase key, phones that registered, the last messages and
     * the last refusal from FCM. Never a token.
     */
    public function pushStatus(): array
    {
        $project = FcmPushSender::projectId();

        return [
            'driver' => (string) config('services.push.driver'),
            'credentials_ok' => $project !== null,
            'project' => $project,
            'app_project' => (string) config('services.push.app_project'),
            'devices' => RiderDevice::where('is_active', true)->count(),
            'riders_with_device' => RiderDevice::where('is_active', true)->distinct()->count('rider_id'),
            'last_error' => FcmPushSender::lastError(),
            'recent' => Notification::latest('id')->limit(5)
                ->get(['id', 'title_en', 'title_ar', 'status', 'devices_count', 'push_sent', 'push_failed', 'created_at']),
            'test_riders' => Rider::whereHas('devices', fn($q) => $q->where('is_active', true))
                ->orderBy('full_name')->get(['id', 'full_name']),
        ];
    }

    /**
     * Sends a test push to one rider's phones right now (not through the queue, no inbox row) and says what FCM
     * answered.
     */
    public function testPush(int $riderId): array
    {
        try {
            $rider = Rider::findOrFail($riderId);
            $devices = $rider->devices()->where('is_active', true)->get(['id', 'fcm_token', 'lang']);
            if ($devices->isEmpty()) {
                return ['success' => false, 'message' => __('admin.server.push_no_device')];
            }

            Cache::forget(FcmPushSender::LAST_ERROR_KEY);
            $counts = [PushSender::SENT => 0, PushSender::INVALID => 0, PushSender::FAILED => 0];
            foreach ($devices as $device) {
                $en = $device->lang === 'en';
                $status = app(PushSender::class)->send(
                    [$device->id => $device->fcm_token],
                    $en ? 'SAC Rider: test notification' : 'SAC Rider: إشعار تجريبي',
                    $en ? 'If you can read this, push notifications work.' : 'إذا ظهر لك هذا الإشعار فالإشعارات تعمل.',
                    ['type' => 'test'],
                )[$device->id] ?? PushSender::FAILED;
                if ($status === PushSender::INVALID) {
                    RiderDevice::whereKey($device->id)->update(['is_active' => false]);
                }
                $counts[$status]++;
            }

            ActivityLogger::log('server_push_test', "Sent a test push to rider \"{$rider->full_name}\"", $rider, $counts, null, 'system');

            $fcm = config('services.push.driver') === 'fcm';
            $message = __('admin.server.push_test_result', [
                'sent' => $counts[PushSender::SENT], 'devices' => $devices->count(),
                'invalid' => $counts[PushSender::INVALID], 'failed' => $counts[PushSender::FAILED],
            ]);
            if (!$fcm) {
                $message .= ' ' . __('admin.server.push_log_driver');
            } elseif ($error = FcmPushSender::lastError()) {
                $message .= ' FCM: ' . $error['error'];
            }

            return ['success' => $fcm && $counts[PushSender::SENT] > 0, 'message' => $message];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.server.push_test_failed') . ' ' . Str::limit($e->getMessage(), 200)];
        }
    }

    // ---- Backups -----------------------------------------------------------------------------------------------

    public function backups(): array
    {
        return DatabaseBackup::all();
    }

    public function createBackup(): array
    {
        try {
            $name = DatabaseBackup::create();
            DatabaseBackup::prune(self::KEEP_BACKUPS);
            ActivityLogger::log('server_backup', "Made database backup {$name}", null, [], null, 'system');

            return ['success' => true, 'message' => __('admin.server.backup_made', ['name' => $name])];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.server.backup_failed')];
        }
    }

    public function backupPath(string $name): ?string
    {
        $path = DatabaseBackup::path($name);
        if ($path) {
            ActivityLogger::log('server_backup_download', "Downloaded database backup {$name}", null, [], null, 'system');
        }

        return $path;
    }

    public function deleteBackup(string $name): array
    {
        if (!DatabaseBackup::delete($name)) {
            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
        ActivityLogger::log('server_backup_delete', "Deleted database backup {$name}", null, [], null, 'system');

        return ['success' => true, 'message' => __('admin.server.backup_deleted')];
    }

    // ---- Jobs --------------------------------------------------------------------------------------------------

    /** Queued jobs by queue, and the latest failed jobs (name and the first line of the error only). */
    public function jobs(): array
    {
        $pending = Schema::hasTable('jobs')
            ? DB::table('jobs')->select('queue', DB::raw('COUNT(*) as total'), DB::raw('MIN(created_at) as oldest'))->groupBy('queue')->get()
            : collect();

        $failed = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->latest('failed_at')->limit(50)->get(['id', 'uuid', 'queue', 'payload', 'exception', 'failed_at'])
                ->map(fn($job) => [
                    'uuid' => $job->uuid,
                    'queue' => $job->queue,
                    'name' => class_basename(json_decode($job->payload, true)['displayName'] ?? '?'),
                    'error' => Str::limit(strtok((string) $job->exception, "\n"), 300),
                    'failed_at' => $job->failed_at,
                ])
            : collect();

        return [
            'pending' => $pending,
            'pending_total' => (int) $pending->sum('total'),
            'failed' => $failed,
            'failed_total' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
        ];
    }

    /** $uuid = 'all' for every failed job. */
    public function retryFailed(string $uuid): array
    {
        return $this->failedAction('queue:retry', ['id' => [$uuid]], $uuid, 'retried', 'server_job_retry');
    }

    public function forgetFailed(string $uuid): array
    {
        return $uuid === 'all'
            ? $this->failedAction('queue:flush', [], $uuid, 'flushed', 'server_job_flush')
            : $this->failedAction('queue:forget', ['id' => $uuid], $uuid, 'forgotten', 'server_job_forget');
    }

    private function failedAction(string $command, array $args, string $uuid, string $done, string $action): array
    {
        if ($uuid !== 'all' && !Str::isUuid($uuid)) {
            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
        try {
            $code = Artisan::call($command, $args);
            ActivityLogger::log($action, "Failed jobs: php artisan {$command} ({$uuid})", null, [], null, 'system');

            return ['success' => $code === 0, 'message' => __($code === 0 ? "admin.server.jobs_{$done}" : 'admin.common.save_failed')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    // ---- Logs --------------------------------------------------------------------------------------------------

    public function logFiles(): array
    {
        return LogReader::files();
    }

    public function readLog(?string $file, int $lines, ?string $search): array
    {
        $path = LogReader::path($file);

        return $path ? LogReader::tail($path, $lines, $search) : [];
    }

    public function logPath(?string $file): ?string
    {
        return LogReader::path($file);
    }

    public function clearLog(string $file): array
    {
        $path = LogReader::path($file);
        if (!$path || !LogReader::clear($path)) {
            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
        ActivityLogger::log('server_log_clear', "Cleared log file {$file}", null, [], null, 'system');

        return ['success' => true, 'message' => __('admin.server.log_cleared', ['file' => $file])];
    }
}
