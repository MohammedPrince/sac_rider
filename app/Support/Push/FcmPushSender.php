<?php

namespace App\Support\Push;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Firebase Cloud Messaging, HTTP v1 API (no SDK).
 *
 * Needs a Firebase service-account JSON file (Firebase console > Project settings > Service accounts),
 * kept outside git: FCM_CREDENTIALS=storage/app/private/firebase.json. The project id is read from it.
 *
 * Security: tokens, the access token and FCM response bodies are never logged (they can carry the token).
 */
class FcmPushSender implements PushSender
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const CONCURRENCY = 25;

    /** Cache key of the last FCM refusal, for Server tools (HTTP status and error code only: never a token). */
    public const LAST_ERROR_KEY = 'push:last_error';

    private ?array $credentials = null;

    public function __construct(private readonly string $credentialsPath)
    {
    }

    public function send(array $tokens, string $title, ?string $body, array $data = []): array
    {
        if ($tokens === []) {
            return [];
        }

        $accessToken = $this->accessToken();
        $url = 'https://fcm.googleapis.com/v1/projects/' . $this->credentials()['project_id'] . '/messages:send';
        $notification = array_filter(['title' => $title, 'body' => $body], fn($v) => $v !== null && $v !== '');
        $data = array_map('strval', $data);

        $results = [];
        foreach (array_chunk($tokens, self::CONCURRENCY, true) as $chunk) {
            $responses = Http::pool(fn(Pool $pool) => array_map(
                fn(string $token, $key) => $pool->as((string) $key)
                    ->withToken($accessToken)
                    ->timeout(15)
                    ->post($url, ['message' => [
                        'token' => $token,
                        'notification' => $notification,
                        'data' => $data,
                        'android' => ['priority' => 'high', 'notification' => ['sound' => 'default']],
                        'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
                    ]]),
                $chunk,
                array_keys($chunk),
            ));

            foreach (array_keys($chunk) as $key) {
                $results[$key] = $this->status($responses[(string) $key] ?? null);
            }
        }

        return $results;
    }

    /** 404 UNREGISTERED and 400 INVALID_ARGUMENT (a malformed token) mean the token will never work again. */
    private function status(mixed $response): string
    {
        if (!$response instanceof Response) {
            return self::FAILED;    // connection error
        }
        if ($response->successful()) {
            return self::SENT;
        }

        $code = $response->json('error.details.0.errorCode') ?? $response->json('error.status');
        self::rememberError('HTTP ' . $response->status() . ($code ? ' ' . $code : ''));

        return $response->status() === 404 || in_array($code, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)
            ? self::INVALID
            : self::FAILED;
    }

    /** OAuth access token from a signed service-account JWT, cached for 50 minutes (it lasts 60). */
    private function accessToken(): string
    {
        return Cache::remember('fcm:access-token:' . sha1($this->credentialsPath), now()->addMinutes(50), function () {
            $creds = $this->credentials();
            $now = time();
            $segments = [
                $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                $this->base64Url(json_encode([
                    'iss' => $creds['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => $creds['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];
            if (!openssl_sign(implode('.', $segments), $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('FCM: could not sign the service-account JWT.');
            }
            $segments[] = $this->base64Url($signature);

            $response = Http::asForm()->timeout(15)->post($creds['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments),
            ]);
            if (!$response->successful() || !$response->json('access_token')) {
                $error = 'FCM: Google refused the service account (HTTP ' . $response->status() . ').';
                self::rememberError($error);
                throw new RuntimeException($error);
            }

            return $response->json('access_token');
        });
    }

    /** FCM_CREDENTIALS as an absolute path (relative paths are from the project root). */
    public static function resolvePath(string $path): string
    {
        return $path !== '' && !preg_match('/^([A-Za-z]:)?[\\\\\/]/', $path) ? base_path($path) : $path;
    }

    private static function rememberError(string $error): void
    {
        try {
            Cache::put(self::LAST_ERROR_KEY, ['error' => $error, 'at' => time()], now()->addDays(7));
        } catch (Throwable) {
        }
    }

    /** @return array{error: string, at: int}|null */
    public static function lastError(): ?array
    {
        return Cache::get(self::LAST_ERROR_KEY);
    }

    /** The Firebase project the service account belongs to (not the key), or null. */
    public static function projectId(): ?string
    {
        $path = self::resolvePath((string) config('services.push.fcm_credentials'));
        if (!is_readable($path)) {
            return null;
        }
        $json = json_decode((string) @file_get_contents($path), true);

        return is_array($json) ? ($json['project_id'] ?? null) : null;
    }

    /** For the admin panel: is the service-account file there? (Does not read the key.) */
    public static function credentialsMissing(): bool
    {
        return config('services.push.driver') === 'fcm'
            && !is_readable(self::resolvePath((string) config('services.push.fcm_credentials')));
    }

    private function credentials(): array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $path = self::resolvePath($this->credentialsPath);

        try {
            $json = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            self::rememberError('FCM_CREDENTIALS file missing or not JSON');
            throw new RuntimeException('FCM: FCM_CREDENTIALS does not point to a readable service-account JSON file.');
        }
        foreach (['project_id', 'client_email', 'private_key'] as $key) {
            if (empty($json[$key])) {
                self::rememberError("Service-account file has no {$key}");
                throw new RuntimeException("FCM: the service-account file has no {$key}.");
            }
        }

        return $this->credentials = $json;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
