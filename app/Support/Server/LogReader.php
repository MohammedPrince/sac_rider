<?php

namespace App\Support\Server;

/**
 * Reads the app's log files in storage/logs for the admin "Server tools" page. Reads only the end of a file, so a
 * large laravel.log is fine. sms.log is left out: on local machines it holds sign-in codes.
 */
class LogReader
{
    private const HIDDEN = ['sms.log'];

    public static function directory(): string
    {
        return storage_path('logs');
    }

    /** @return array<int, array{name: string, size: int, modified: int}> newest first */
    public static function files(): array
    {
        $list = [];
        foreach (glob(self::directory() . DIRECTORY_SEPARATOR . '*.log') ?: [] as $file) {
            $name = basename($file);
            if (!in_array($name, self::HIDDEN, true)) {
                $list[] = ['name' => $name, 'size' => (int) filesize($file), 'modified' => (int) filemtime($file)];
            }
        }
        usort($list, fn($a, $b) => $b['modified'] <=> $a['modified']);

        return $list;
    }

    /** Full path of a listed log file, or null. */
    public static function path(?string $name): ?string
    {
        if ($name === null || !preg_match('/^[A-Za-z0-9._-]+\.log$/', $name) || in_array($name, self::HIDDEN, true)) {
            return null;
        }
        $path = self::directory() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    /**
     * The last $lines lines (oldest first). With $search, only lines that contain it (case ignored), still from the
     * end of the file: at most the last 5 MB are searched.
     */
    public static function tail(string $path, int $lines, ?string $search = null): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        $size = filesize($path);
        $limit = $search ? 5 * 1024 * 1024 : 2 * 1024 * 1024;
        $pos = $size;
        $buffer = '';
        $found = [];

        while ($pos > 0 && $size - $pos < $limit) {
            $read = (int) min(64 * 1024, $pos);
            $pos -= $read;
            fseek($handle, $pos);
            $buffer = fread($handle, $read) . $buffer;

            $parts = explode("\n", $buffer);
            // The first piece may be cut in half: keep it for the next read (unless at the start of the file).
            $buffer = $pos > 0 ? array_shift($parts) : '';
            foreach (array_reverse($parts) as $line) {
                $line = rtrim($line, "\r");
                if ($line === '' || ($search && stripos($line, $search) === false)) {
                    continue;
                }
                $found[] = $line;
                if (count($found) >= $lines) {
                    break 2;
                }
            }
        }
        fclose($handle);

        return array_reverse($found);
    }

    public static function clear(string $path): bool
    {
        return file_put_contents($path, '') !== false;
    }
}
