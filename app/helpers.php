<?php

if (!function_exists('asset_v')) {
    /**
     * asset() URL with a cache-busting version (a hash of the file contents),
     * so browsers fetch a changed CSS/JS file at once.
     */
    function asset_v(string $path): string
    {
        static $versions = [];

        $file = public_path($path);
        if (!array_key_exists($path, $versions)) {
            $versions[$path] = is_file($file) ? substr(hash_file('sha256', $file), 0, 16) : null;
        }

        return asset($path) . ($versions[$path] ? '?v=' . $versions[$path] : '');
    }
}

if (!function_exists('is_rtl')) {
    /** True when the current language is written right to left (Arabic). */
    function is_rtl(): bool
    {
        return app()->getLocale() === 'ar';
    }
}

if (!function_exists('current_url_with')) {
    /**
     * The current page with these query values changed (the rest of the query string kept). Built with url(),
     * so it follows APP_URL on the server (never the public_html/Repositories/… folder path).
     */
    function current_url_with(array $query): string
    {
        $merged = array_merge(request()->query(), $query);

        return url()->current() . ($merged ? '?' . \Illuminate\Support\Arr::query($merged) : '');
    }
}

if (!function_exists('lang_url')) {
    /** The current page in the other language (keeps the query string). */
    function lang_url(string $locale): string
    {
        return current_url_with(['lang' => $locale]);
    }
}

if (!function_exists('format_duration')) {
    /** 3720 seconds -> "1:02:00", 600 -> "10:00". */
    function format_duration(?int $seconds): string
    {
        $seconds = max(0, (int) $seconds);
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
    }
}

if (!function_exists('name_initials')) {
    /**
     * Avatar letters for a name. Prefers English letters; a name with none
     * falls back to its first characters, never a broken byte.
     */
    function name_initials(?string $name, int $length = 1, string $fallback = '?'): string
    {
        $name = trim((string) $name);

        if (preg_match_all('/[A-Za-z]/', $name, $letters) && $letters[0]) {
            return strtoupper(implode('', array_slice($letters[0], 0, $length)));
        }

        return mb_strtoupper(mb_substr($name, 0, $length)) ?: $fallback;
    }
}

if (!function_exists('format_bytes')) {
    /** 1536 -> "1.5 KB", 25000000 -> "23.8 MB". */
    function format_bytes(?int $bytes): string
    {
        $bytes = max(0, (int) $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $size = (float) $bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return ($i === 0 ? (string) $bytes : number_format($size, 1)) . ' ' . $units[$i];
    }
}
