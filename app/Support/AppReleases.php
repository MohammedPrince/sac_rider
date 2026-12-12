<?php

namespace App\Support;

use App\Models\AppRelease;
use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

/**
 * App downloads and update rules, set in the admin panel (System > App & downloads), kept in tbl_app_settings:
 *
 * - show_download: the landing page shows the "Get the app" links (1) or hides them (0).
 * - android_release_id: the uploaded APK served at /download/android.
 * - update_<platform>_*: like sunXfinder's tbl_app_versions. An app older than minimum_version is told to update;
 *   with force it cannot be used until it does, otherwise the rider may choose "Later".
 *
 * GET /app/status carries the rules as "update" (RIDER_API.md 4.12); the app compares them with its own version.
 */
class AppReleases
{
    public const PLATFORMS = ['android', 'ios'];

    /** 1.2, 1.2.3 or 1.2.3.4 (the app's version name, without the +build). */
    public const VERSION_PATTERN = '/^\d{1,4}(\.\d{1,4}){1,3}$/';

    private const CACHE_KEY = 'app_releases';

    private const FIELDS = ['minimum_version', 'force', 'url', 'message_en', 'message_ar'];

    public static function settings(): array
    {
        try {
            return self::load();
        } catch (\Throwable $e) {
            // The landing page must open even when the database is down: defaults, not cached.
            report($e);

            return ['show_download' => true, 'android_release_id' => null,
                'update' => array_fill_keys(self::PLATFORMS, ['minimum_version' => null, 'force' => false, 'url' => null, 'message_en' => null, 'message_ar' => null])];
        }
    }

    private static function load(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $keys = ['show_download', 'android_release_id'];
            foreach (self::PLATFORMS as $p) {
                foreach (self::FIELDS as $field) {
                    $keys[] = "update_{$p}_{$field}";
                }
            }
            $v = AppSetting::whereIn('key', $keys)->pluck('value', 'key');

            $settings = [
                'show_download' => ($v['show_download'] ?? '1') === '1',
                'android_release_id' => isset($v['android_release_id']) ? (int) $v['android_release_id'] : null,
            ];
            foreach (self::PLATFORMS as $p) {
                $settings['update'][$p] = [
                    'minimum_version' => $v["update_{$p}_minimum_version"] ?? null,
                    'force' => ($v["update_{$p}_force"] ?? '0') === '1',
                    'url' => $v["update_{$p}_url"] ?? null,
                    'message_en' => $v["update_{$p}_message_en"] ?? null,
                    'message_ar' => $v["update_{$p}_message_ar"] ?? null,
                ];
            }

            return $settings;
        });
    }

    public static function showDownload(): bool
    {
        return self::settings()['show_download'];
    }

    public static function setShowDownload(bool $show): void
    {
        self::put(['show_download' => $show ? '1' : '0']);
    }

    /** The APK the website and the update prompt hand out, if any. */
    public static function currentAndroid(): ?AppRelease
    {
        $id = self::settings()['android_release_id'];

        return $id ? AppRelease::where('platform', 'android')->find($id) : null;
    }

    public static function setCurrentAndroid(?AppRelease $release): void
    {
        self::put(['android_release_id' => $release?->id]);
    }

    /** @param array{minimum_version: ?string, force: bool, url: ?string, message_en: ?string, message_ar: ?string} $rule */
    public static function setUpdateRule(string $platform, array $rule): void
    {
        $values = [];
        foreach (['en', 'ar'] as $lang) {
            // The form shows the default message as text: saved unchanged, it stays the default (force or not).
            $text = trim((string) ($rule["message_{$lang}"] ?? ''));
            $defaults = [__('api.update.force', [], $lang), __('api.update.optional', [], $lang)];
            $rule["message_{$lang}"] = $text === '' || in_array($text, $defaults, true) ? null : $text;
        }
        foreach (self::FIELDS as $field) {
            $value = $rule[$field] ?? null;
            $values["update_{$platform}_{$field}"] = is_bool($value) ? ($value ? '1' : '0') : $value;
        }
        self::put($values);
    }

    /**
     * Where a phone gets the app: the admin's own link for the platform, else (Android) the uploaded APK, else the
     * store page from .env (SITE_ANDROID_URL / SITE_IOS_URL).
     */
    public static function downloadUrl(string $platform): ?string
    {
        $own = self::settings()['update'][$platform]['url'] ?? null;
        if ($own) {
            return $own;
        }
        if ($platform === 'android' && self::currentAndroid()) {
            return route('download.android');
        }

        return config("site.{$platform}_url") ?: null;
    }

    /** "update" in GET /app/status: per platform, null when no minimum version is set. */
    public static function forApi(): array
    {
        $lang = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $result = [];
        foreach (self::PLATFORMS as $p) {
            $rule = self::settings()['update'][$p];
            $result[$p] = $rule['minimum_version'] ? [
                'minimum_version' => $rule['minimum_version'],
                'latest_version' => $p === 'android' ? self::currentAndroid()?->version : null,
                'force' => $rule['force'],
                'url' => self::downloadUrl($p),
                'message' => $rule["message_{$lang}"] ?: __($rule['force'] ? 'api.update.force' : 'api.update.optional'),
            ] : null;
        }

        return $result;
    }

    private static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            AppSetting::updateOrCreate(['key' => $key], ['value' => $value === '' || $value === null ? null : (string) $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }
}
