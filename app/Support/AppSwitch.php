<?php

namespace App\Support;

use App\Exceptions\ApiException;
use App\Models\AppSetting;
use App\Models\Rider;
use Illuminate\Support\Facades\Cache;

/**
 * Turns the rider app off from the admin panel: for every rider (the whole API answers 503 app_disabled,
 * except GET /app/status) or for one rider (tbl_riders.app_enabled = false: 403 app_disabled_rider).
 * Riders stay signed in, so when the app is turned on again they carry on where they were.
 * The club can write the message riders see, in English and Arabic; empty means the default text.
 */
class AppSwitch
{
    private const CACHE_KEY = 'app_switch';

    /** @return array{enabled: bool, message_en: ?string, message_ar: ?string} */
    public static function settings(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $values = AppSetting::whereIn('key', ['app_enabled', 'app_message_en', 'app_message_ar'])->pluck('value', 'key');

            return [
                'enabled' => ($values['app_enabled'] ?? '1') === '1',
                'message_en' => $values['app_message_en'] ?? null,
                'message_ar' => $values['app_message_ar'] ?? null,
            ];
        });
    }

    public static function isOn(): bool
    {
        return self::settings()['enabled'];
    }

    public static function set(bool $enabled, ?string $messageEn, ?string $messageAr): void
    {
        // The form shows the default message as text: saved unchanged, it stays the default (and follows its wording).
        $messageEn = self::ownText($messageEn, __('api.errors.app_disabled', [], 'en'));
        $messageAr = self::ownText($messageAr, __('api.errors.app_disabled', [], 'ar'));
        foreach (['app_enabled' => $enabled ? '1' : '0', 'app_message_en' => $messageEn, 'app_message_ar' => $messageAr] as $key => $value) {
            AppSetting::updateOrCreate(['key' => $key], ['value' => $value === '' ? null : $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }

    /** The club's own message in the request's language, or the default one. */
    public static function message(): string
    {
        $own = self::settings()['message_' . (app()->getLocale() === 'ar' ? 'ar' : 'en')];

        return $own ?: __('api.errors.app_disabled');
    }

    /** 503 app_disabled while the app is off for everyone. */
    public static function ensureOn(): void
    {
        if (!self::isOn()) {
            throw new ApiException(503, 'app_disabled', self::message());
        }
    }

    /** Signing in and every rider request: blocked accounts first, then the rider's own switch. */
    public static function ensureRiderAllowed(Rider $rider): void
    {
        if ($rider->isBlocked()) {
            throw ApiException::make(403, 'account_' . $rider->status);
        }
        if (!$rider->app_enabled) {
            throw ApiException::make(403, 'app_disabled_rider');
        }
    }

    /**
     * GET /app/status: what the app shows. scope "all" = off for everyone, "rider" = off for this rider,
     * "suspended" / "rejected" = this rider's account is blocked.
     *
     * @return array{enabled: bool, scope: ?string, message: ?string}
     */
    public static function statusFor(?Rider $rider): array
    {
        if (!self::isOn()) {
            return ['enabled' => false, 'scope' => 'all', 'message' => self::message()];
        }
        // Suspended / rejected: the app locks until the club reactivates the account.
        if ($rider && $rider->isBlocked()) {
            return ['enabled' => false, 'scope' => $rider->status, 'message' => __('api.errors.account_' . $rider->status)];
        }
        if ($rider && !$rider->app_enabled) {
            return ['enabled' => false, 'scope' => 'rider', 'message' => __('api.errors.app_disabled_rider')];
        }

        return ['enabled' => true, 'scope' => null, 'message' => null];
    }

    /** null when the admin left the default text as it was. */
    private static function ownText(?string $text, string $default): ?string
    {
        $text = trim((string) $text);

        return $text === '' || $text === $default ? null : $text;
    }
}
