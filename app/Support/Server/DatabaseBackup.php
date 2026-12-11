<?php

namespace App\Support\Server;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Database backups as gzipped SQL files in storage/app/private/backups (never public: they hold password hashes and
 * encrypted tokens). Written in plain PHP, so it works on hosts where mysqldump / exec() are not allowed.
 * Restore: gunzip, then import the .sql file in phpMyAdmin or `mysql dbname < file.sql`.
 */
class DatabaseBackup
{
    /** Only these names are ever read, sent or deleted: no path tricks. */
    public const NAME_PATTERN = '/^sac-\d{8}-\d{6}\.sql\.gz$/';

    /** Structure only: cache rows, sessions and queued jobs are not worth restoring. */
    private const SKIP_DATA = ['cache', 'cache_locks', 'sessions', 'jobs'];

    private const ROWS_PER_INSERT = 200;

    /** Tests point this at a temporary folder, so they never touch real backups. */
    public static ?string $directory = null;

    public static function directory(): string
    {
        return self::$directory ?? storage_path('app/private/backups');
    }

    /** Makes a new backup; returns its file name. */
    public static function create(): string
    {
        $dir = self::directory();
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create the backups folder.');
        }

        @set_time_limit(300);
        $name = 'sac-' . now()->format('Ymd-His') . '.sql.gz';
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        $gz = gzopen($path, 'wb6');
        if ($gz === false) {
            throw new RuntimeException('Cannot write the backup file.');
        }

        try {
            self::dump($gz);
        } catch (\Throwable $e) {
            gzclose($gz);
            @unlink($path);
            throw $e;
        }
        gzclose($gz);

        return $name;
    }

    /** @param resource $gz */
    private static function dump($gz): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();
        $mysql = in_array($driver, ['mysql', 'mariadb'], true);

        gzwrite($gz, "-- SAC database backup\n-- Made " . now()->toDateTimeString() . ' (' . config('app.timezone') . ")\n\n");
        if ($mysql) {
            gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        }

        foreach (self::tables($driver) as $table) {
            $quoted = $mysql ? "`{$table}`" : "\"{$table}\"";
            gzwrite($gz, "-- Table {$table}\nDROP TABLE IF EXISTS {$quoted};\n" . self::createStatement($driver, $table) . ";\n\n");

            if (in_array($table, self::SKIP_DATA, true)) {
                continue;
            }

            $batch = [];
            foreach (DB::table($table)->cursor() as $row) {
                $batch[] = '(' . implode(',', array_map(
                    fn($v) => $v === null ? 'NULL' : (is_bool($v) ? (int) $v : $pdo->quote((string) $v)),
                    (array) $row,
                )) . ')';
                if (count($batch) >= self::ROWS_PER_INSERT) {
                    gzwrite($gz, "INSERT INTO {$quoted} VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                gzwrite($gz, "INSERT INTO {$quoted} VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            gzwrite($gz, "\n");
        }

        if ($mysql) {
            gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
    }

    /** @return string[] */
    private static function tables(string $driver): array
    {
        if ($driver === 'sqlite') {
            return array_map(fn($r) => $r->name, DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"));
        }

        return array_map(fn($r) => array_values((array) $r)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
    }

    private static function createStatement(string $driver, string $table): string
    {
        if ($driver === 'sqlite') {
            return DB::selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $table])->sql;
        }

        return array_values((array) DB::selectOne("SHOW CREATE TABLE `{$table}`"))[1];
    }

    /** Newest first. @return array<int, array{name: string, size: int, created_at: Carbon}> */
    public static function all(): array
    {
        $files = glob(self::directory() . DIRECTORY_SEPARATOR . 'sac-*.sql.gz') ?: [];
        $list = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (preg_match(self::NAME_PATTERN, $name)) {
                $list[] = ['name' => $name, 'size' => (int) filesize($file), 'created_at' => Carbon::createFromTimestamp(filemtime($file))];
            }
        }
        usort($list, fn($a, $b) => strcmp($b['name'], $a['name']));

        return $list;
    }

    /** Full path of a backup, or null for a name that is not one. */
    public static function path(string $name): ?string
    {
        if (!preg_match(self::NAME_PATTERN, $name)) {
            return null;
        }
        $path = self::directory() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    public static function delete(string $name): bool
    {
        $path = self::path($name);

        return $path !== null && @unlink($path);
    }

    /** Keeps the newest $keep backups; returns how many were deleted. */
    public static function prune(int $keep): int
    {
        $deleted = 0;
        foreach (array_slice(self::all(), max(1, $keep)) as $old) {
            $deleted += self::delete($old['name']) ? 1 : 0;
        }

        return $deleted;
    }
}
