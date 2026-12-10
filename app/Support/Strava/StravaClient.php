<?php

namespace App\Support\Strava;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Every call to Strava. Responses are checked by hand instead of ->throw(): Laravel's RequestException puts the
 * response body in its message, and the token endpoint's body holds the rider's tokens.
 */
class StravaClient
{
    public const OAUTH_URL = 'https://www.strava.com/oauth';

    public const API_URL = 'https://www.strava.com/api/v3';

    public function isConfigured(): bool
    {
        return filled(config('services.strava.client_id')) && filled(config('services.strava.client_secret'));
    }

    /** oauth/mobile/authorize: opens the Strava app when it is installed. */
    public function authorizeUrl(string $state): string
    {
        return self::OAUTH_URL . '/mobile/authorize?' . http_build_query([
            'client_id' => config('services.strava.client_id'),
            'redirect_uri' => config('services.strava.redirect_uri'),
            'response_type' => 'code',
            'approval_prompt' => 'auto',
            'scope' => 'activity:write,read',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{athlete: array, access_token: string, refresh_token: string, expires_at: int} */
    public function exchangeCode(string $code): array
    {
        return $this->token(['code' => $code, 'grant_type' => 'authorization_code']);
    }

    /** The refresh token can change: store the one returned. */
    public function refresh(string $refreshToken): array
    {
        return $this->token(['refresh_token' => $refreshToken, 'grant_type' => 'refresh_token']);
    }

    /**
     * Revokes the rider's grant: POST /oauth/revoke with the club app's credentials (HTTP Basic).
     * It replaces /oauth/deauthorize, which Strava stops supporting on 1 June 2027. Answers 200 even for an
     * unknown token. Both tokens are revoked: a refresh token alone could still mint access tokens.
     */
    public function revoke(string $refreshToken, string $accessToken): void
    {
        foreach (['refresh_token' => $refreshToken, 'access_token' => $accessToken] as $hint => $token) {
            $this->send(fn() => Http::asForm()
                ->withBasicAuth((string) config('services.strava.client_id'), (string) config('services.strava.client_secret'))
                ->post(self::OAUTH_URL . '/revoke', ['token' => $token, 'token_type_hint' => $hint]));
        }
    }

    /** @return array{id: int, error: ?string, activity_id: ?int, status: ?string} */
    public function uploadGpx(string $accessToken, string $gpx, array $fields): array
    {
        return $this->send(fn() => $this->api($accessToken)
            ->attach('file', $gpx, $fields['external_id'], ['Content-Type' => 'application/gpx+xml'])
            ->post(self::API_URL . '/uploads', $fields + ['data_type' => 'gpx']));
    }

    public function uploadStatus(string $accessToken, int $uploadId): array
    {
        return $this->send(fn() => $this->api($accessToken)->get(self::API_URL . "/uploads/{$uploadId}"));
    }

    /** A manual activity (indoor rides: no GPS). */
    public function createActivity(string $accessToken, array $fields): array
    {
        return $this->send(fn() => $this->api($accessToken)->asForm()->post(self::API_URL . '/activities', $fields));
    }

    private function token(array $params): array
    {
        return $this->send(fn() => Http::asForm()->post(self::OAUTH_URL . '/token', $params + [
            'client_id' => config('services.strava.client_id'),
            'client_secret' => config('services.strava.client_secret'),
        ]));
    }

    private function api(string $accessToken): PendingRequest
    {
        return Http::withToken($accessToken)->acceptJson()->timeout(30);
    }

    /** @param callable(): Response $request */
    private function send(callable $request): array
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw new StravaException(StravaException::UNAVAILABLE, 'Strava could not be reached.');
        }

        if ($response->successful()) {
            return (array) $response->json();
        }

        $status = $response->status();
        $kind = match (true) {
            $status === 401 => StravaException::UNAUTHORIZED,
            $status === 429 || $status >= 500 => StravaException::UNAVAILABLE,
            default => StravaException::REJECTED,
        };
        $json = (array) $response->json();
        $errors = array_values(array_filter((array) ($json['errors'] ?? []), 'is_array'));

        throw new StravaException($kind, $this->errorText($json, $errors, $status), $status, $errors);
    }

    /**
     * Strava's own words. API faults: {"message", "errors": [{"resource", "field", "code"}]}.
     * A refused upload (400): {"error": "...", "status": "..."}, which may contain escaped HTML.
     */
    private function errorText(array $json, array $errors, int $status): string
    {
        if (filled($json['error'] ?? null)) {
            return self::plainText((string) $json['error']);
        }

        $parts = [(string) ($json['message'] ?? 'Strava error ' . $status)];
        foreach ($errors as $error) {
            $parts[] = trim(implode(' ', array_filter([$error['resource'] ?? null, $error['field'] ?? null, $error['code'] ?? null])));
        }

        return mb_substr(implode(': ', array_filter($parts)), 0, 300);
    }

    /** Upload errors "may include escaped HTML": decode, drop tags, keep 300 characters. */
    public static function plainText(string $text): string
    {
        $text = strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return mb_substr(trim(preg_replace('/\s+/', ' ', $text)), 0, 300);
    }
}
