<?php

namespace App\Providers;

use App\Support\Push\FcmPushSender;
use App\Support\Push\LogPushSender;
use App\Support\Push\PushSender;
use App\Support\Sms\LogSmsSender;
use App\Support\Sms\SmsSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Add real providers here (e.g. 'twilio' => TwilioSmsSender::class) and set SMS_DRIVER.
        $this->app->bind(SmsSender::class, fn() => match (config('services.sms.driver')) {
            'log' => new LogSmsSender(),
            default => throw new InvalidArgumentException('Unknown SMS_DRIVER: ' . config('services.sms.driver')),
        });

        $this->app->bind(PushSender::class, fn() => match (config('services.push.driver')) {
            'log' => new LogPushSender(),
            'fcm' => new FcmPushSender((string) config('services.push.fcm_credentials')),
            default => throw new InvalidArgumentException('Unknown PUSH_DRIVER: ' . config('services.push.driver')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimits();
        $this->forceRootUrl();
    }

    /**
     * On the server the app lives in public_html/Repositories/sac_rider and public_html/.htaccess forwards to its
     * public folder. Links, forms and assets must always use APP_URL (https://sac-app.com/admin/login), never the
     * folder path, whichever address the request came in on. Local WAMP (a sub-folder URL) is left alone.
     */
    private function forceRootUrl(): void
    {
        $root = rtrim((string) config('app.url'), '/');
        if (!$this->app->environment('production') || $root === '') {
            return;
        }

        URL::forceRootUrl($root);
        if (str_starts_with($root, 'https://')) {
            URL::forceScheme('https');
        }
    }

    /** Rider API limits (RIDER_API.md section 5). Phone numbers are hashed in cache keys. */
    private function configureRateLimits(): void
    {
        // The same number typed as 0912… or +249912… counts once.
        $phoneKey = fn(Request $request) => sha1((string) (\App\Support\Phone::normalize((string) $request->input('phone')) ?? $request->input('phone')));

        RateLimiter::for('otp-request', fn(Request $request) => [
            Limit::perMinute(1)->by('otp-req-min:' . $phoneKey($request)),
            Limit::perHour(5)->by('otp-req-hour:' . $phoneKey($request)),
            Limit::perHour(20)->by('otp-req-ip:' . $request->ip()),
        ]);

        // Wrong tries per code are counted on the code itself (OtpCode::MAX_ATTEMPTS).
        RateLimiter::for('otp-verify', fn(Request $request) => Limit::perHour(30)->by('otp-verify-ip:' . $request->ip()));

        // Phone (or email) + password: slows down password guessing per account and per network.
        $emailKey = fn(Request $request) => $request->filled('phone')
            ? $phoneKey($request)
            : sha1(mb_strtolower(trim((string) $request->input('email'))));
        RateLimiter::for('rider-login', fn(Request $request) => [
            Limit::perMinute(5)->by('login-min:' . $emailKey($request) . '|' . $request->ip()),
            Limit::perHour(20)->by('login-hour:' . $emailKey($request)),
            Limit::perHour(60)->by('login-ip:' . $request->ip()),
        ]);

        RateLimiter::for('rider-api', fn(Request $request) => Limit::perMinute(120)->by(
            $request->user() ? 'rider:' . $request->user()->getKey() : 'ip:' . $request->ip()
        ));

        // Strava's limits (200 / 15 min, 2,000 / day) are shared by the whole club: one rider cannot use them up.
        RateLimiter::for('strava-upload', fn(Request $request) => [
            Limit::perMinute(10)->by('strava-min:' . $request->user()?->getKey()),
            Limit::perDay(100)->by('strava-day:' . $request->user()?->getKey()),
        ]);
    }
}
