<?php

namespace App\Repositories\Api;

use App\Exceptions\ApiException;
use App\Jobs\FinishStravaUpload;
use App\Models\Ride;
use App\Models\Rider;
use App\Models\StravaLink;
use App\Support\Strava\GpxBuilder;
use App\Support\Strava\StravaClient;
use App\Support\Strava\StravaException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

/**
 * Strava for riders (RIDER_API.md 4.8). The server holds the club app's secret and the riders' tokens;
 * the app only opens Strava's login page and passes the answer on.
 * Never log tokens or points: Strava failures are logged with the ride id and HTTP status only.
 */
class StravaRepository
{
    public const STATE_TTL_SECONDS = 600;

    /** The queued job keeps checking a slow upload for about 10 minutes. */
    public const JOB_ATTEMPTS = 20;

    public function __construct(protected StravaClient $strava, protected RideRepository $rides)
    {
    }

    // ---- Connection -------------------------------------------------------------------------------------

    /** {connected, athlete_name, auto_upload}. A link whose refresh Strava refuses is removed. */
    public function status(Rider $rider): array
    {
        $link = $rider->stravaLink;

        if ($link && $link->needsRefresh()) {
            try {
                $this->refresh($link);
            } catch (StravaException $e) {
                if ($e->kind === StravaException::UNAUTHORIZED) {
                    $link = null;
                }
                // Strava down: the link is still there, report it as connected.
            }
        }

        return $this->statusFor($link);
    }

    public function authorizeUrl(Rider $rider): string
    {
        if (!$this->strava->isConfigured()) {
            Log::warning('Strava is not configured: set STRAVA_CLIENT_ID and STRAVA_CLIENT_SECRET.');
            throw ApiException::make(503, 'strava_unavailable');
        }

        $state = Str::random(48);
        Cache::put("strava_state:{$state}", $rider->id, self::STATE_TTL_SECONDS);

        return $this->strava->authorizeUrl($state);
    }

    public function connect(Rider $rider, string $code, string $state, string $scope): array
    {
        // Single use: pulled whether or not it matches.
        $owner = Cache::pull("strava_state:{$state}");
        if ($owner === null || (int) $owner !== (int) $rider->id) {
            throw ApiException::make(422, 'strava_state');
        }

        if (!in_array('activity:write', array_map('trim', explode(',', $scope)), true)) {
            throw ApiException::make(422, 'strava_scope');
        }

        try {
            $token = $this->strava->exchangeCode($code);
        } catch (StravaException $e) {
            Log::warning('Strava code exchange failed', ['rider_id' => $rider->id, 'status' => $e->status]);
            throw ApiException::make(502, 'strava_unavailable');
        }

        try {
            $athlete = (array) ($token['athlete'] ?? []);
            $link = StravaLink::firstOrNew(['rider_id' => $rider->id]);
            $link->fill([
                'athlete_id' => (int) ($athlete['id'] ?? 0),
                'athlete_name' => $this->athleteName($athlete),
                'access_token' => $token['access_token'],
                'refresh_token' => $token['refresh_token'],
                'expires_at' => Carbon::createFromTimestamp((int) $token['expires_at']),
                'scope' => Str::limit($scope, 100, ''),
            ]);
            $link->save();

            return ['success' => true, 'status' => $this->statusFor($link)];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }
    }

    public function setAutoUpload(Rider $rider, bool $autoUpload): array
    {
        $link = $rider->stravaLink ?? throw ApiException::make(409, 'strava_not_connected');

        try {
            $link->forceFill(['auto_upload' => $autoUpload])->save();

            return ['success' => true, 'status' => $this->statusFor($link)];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }
    }

    /** Revoke the grant on Strava (errors ignored) and forget the link. Rides already on Strava stay there. */
    public function disconnect(Rider $rider): void
    {
        $link = $rider->stravaLink;
        if (!$link) {
            return;
        }

        try {
            $this->strava->revoke($link->refresh_token, $link->access_token);
        } catch (Throwable) {
            // Already removed on Strava's side, expired, or Strava is down: the link goes anyway.
        }

        $link->delete();
        $rider->unsetRelation('stravaLink');
    }

    // ---- Ride upload ------------------------------------------------------------------------------------

    /** @return array{status: string, activity_id: ?int, activity_url: ?string} */
    public function upload(Rider $rider, string $clientRideId): array
    {
        $ride = Ride::where('rider_id', $rider->id)->where('client_ride_id', $clientRideId)->first()
            ?? throw ApiException::make(404, 'not_found');

        // The app may ask twice.
        if ($ride->strava_activity_id) {
            return $this->answer('uploaded', $ride->strava_activity_id);
        }

        $link = $rider->stravaLink ?? throw ApiException::make(409, 'strava_not_connected');

        // One upload per ride at a time: a second request while the first runs is "processing".
        $lock = Cache::lock("strava_upload:{$ride->id}", 120);
        if (!$lock->get()) {
            return $this->answer('processing');
        }

        try {
            $token = $this->accessToken($link);

            if ($ride->strava_upload_id) {
                // Sent before and still processing: check once, the queued job keeps going.
                return $this->interpret($this->strava->uploadStatus($token, $ride->strava_upload_id), $ride)
                    ?? $this->answer('processing');
            }

            $points = $this->rides->loadPoints($ride);

            return count($points) >= 2
                ? $this->uploadGpx($token, $rider, $ride, $points)
                : $this->createIndoorActivity($token, $rider, $ride);
        } catch (StravaException $e) {
            throw $this->failure($e, $rider, $ride);
        } finally {
            $lock->release();
        }
    }

    /** Queued job: one more look at an upload Strava was still processing. Returns true when finished. */
    public function finishUpload(Ride $ride, int $attempt): bool
    {
        $link = $ride->rider?->stravaLink;
        if ($ride->strava_activity_id || !$ride->strava_upload_id || !$link) {
            return true;
        }

        try {
            $done = $this->interpret($this->strava->uploadStatus($this->accessToken($link), $ride->strava_upload_id), $ride);
        } catch (StravaException $e) {
            if ($e->kind !== StravaException::UNAVAILABLE) {
                Log::warning('Strava upload failed', ['ride_id' => $ride->id, 'status' => $e->status, 'kind' => $e->kind]);

                return true;
            }
            $done = null;
        }

        if ($done === null && $attempt >= self::JOB_ATTEMPTS) {
            Log::warning('Strava upload still processing, gave up checking', ['ride_id' => $ride->id]);

            return true;
        }

        return $done !== null;
    }

    private function uploadGpx(string $token, Rider $rider, Ride $ride, array $points): array
    {
        $name = $this->activityName($rider, $ride);

        $upload = $this->strava->uploadGpx($token, GpxBuilder::build($ride->started_at, $points, $name), [
            'name' => $name,
            'description' => $this->description($rider, $ride),
            'trainer' => '0',
            'external_id' => "sac-{$rider->id}-{$ride->client_ride_id}.gpx",
        ]);

        // Kept at once, so a retry checks this upload instead of sending the ride again.
        $ride->forceFill(['strava_upload_id' => (int) $upload['id']])->save();

        // Strava: mean processing under 2 s, poll no more than once a second. Status checks count against the
        // smaller read limit (100 / 15 min for a new app), so wait longer each time: 9 checks in ~30 s.
        $result = $this->interpret($upload, $ride);
        foreach ($result === null ? (array) config('services.strava.poll_schedule') : [] as $seconds) {
            Sleep::for((int) $seconds)->seconds();
            $result = $this->interpret($this->strava->uploadStatus($token, $ride->strava_upload_id), $ride);
            if ($result !== null) {
                break;
            }
        }

        if ($result === null) {
            FinishStravaUpload::dispatch($ride->id)->delay(now()->addSeconds(30));

            return $this->answer('processing');
        }

        return $result;
    }

    private function createIndoorActivity(string $token, Rider $rider, Ride $ride): array
    {
        $activity = $this->strava->createActivity($token, [
            'name' => $this->activityName($rider, $ride),
            'sport_type' => $ride->power_source === 'trainer' ? 'VirtualRide' : 'Ride',
            'start_date_local' => $ride->started_at->copy()->setTimezone(config('services.strava.local_timezone'))->format('Y-m-d\TH:i:s'),
            'elapsed_time' => max(1, (int) $ride->elapsed_seconds),
            'distance' => (int) $ride->distance_m,
            'trainer' => 1,
            'description' => $this->description($rider, $ride),
        ]);

        $ride->forceFill(['strava_activity_id' => (int) $activity['id']])->save();

        return $this->answer('uploaded', (int) $activity['id']);
    }

    /** An upload's state: finished (uploaded / duplicate), null while Strava is processing; rejection throws. */
    private function interpret(array $upload, Ride $ride): ?array
    {
        if (!empty($upload['activity_id'])) {
            $ride->forceFill(['strava_activity_id' => (int) $upload['activity_id']])->save();

            return $this->answer('uploaded', (int) $upload['activity_id']);
        }

        $error = StravaClient::plainText((string) ($upload['error'] ?? ''));
        if ($error === '') {
            // "The created activity has been deleted." (by the rider, on Strava): nothing left to wait for.
            if (str_contains(strtolower((string) ($upload['status'] ?? '')), 'deleted')) {
                $ride->forceFill(['strava_upload_id' => null])->save();
                throw new StravaException(StravaException::REJECTED, StravaClient::plainText((string) $upload['status']));
            }

            return null;
        }

        // "… duplicate of activity 1234567890" (sometimes as a link): already on Strava.
        if (preg_match('/duplicate of\D*(\d+)/i', $error, $m)) {
            $ride->forceFill(['strava_activity_id' => (int) $m[1]])->save();

            return $this->answer('duplicate', (int) $m[1]);
        }

        // Rejected: forget the upload so "Upload again" sends the ride again.
        $ride->forceFill(['strava_upload_id' => null])->save();
        throw new StravaException(StravaException::REJECTED, $error);
    }

    private function failure(StravaException $e, Rider $rider, Ride $ride): ApiException
    {
        if ($e->kind === StravaException::UNAUTHORIZED) {
            // The rider removed the club app on Strava: the link is useless now.
            $rider->stravaLink?->delete();

            return ApiException::make(409, 'strava_not_connected');
        }

        Log::warning('Strava upload failed', ['ride_id' => $ride->id, 'status' => $e->status, 'kind' => $e->kind]);

        return $e->kind === StravaException::REJECTED
            ? new ApiException(422, 'strava_rejected', $e->getMessage() ?: __('api.errors.strava_rejected'))
            : ApiException::make(503, 'strava_unavailable');
    }

    // ---- Tokens -----------------------------------------------------------------------------------------

    public function accessToken(StravaLink $link): string
    {
        if ($link->needsRefresh()) {
            $this->refresh($link);
        }

        return $link->access_token;
    }

    /** Refresh under a lock: Strava may rotate the refresh token, and two refreshes at once would race. */
    private function refresh(StravaLink $link): void
    {
        Cache::lock("strava_refresh:{$link->rider_id}", 30)->block(15, function () use ($link) {
            $link->refresh();
            if (!$link->needsRefresh()) {
                return; // Another request refreshed it meanwhile.
            }

            try {
                $token = $this->strava->refresh($link->refresh_token);
            } catch (StravaException $e) {
                // Strava refusing the club's own ID / secret is our problem, not the rider's: keep every link.
                if ($e->isAppCredentialProblem()) {
                    Log::error('Strava refused the club app credentials: check STRAVA_CLIENT_ID / STRAVA_CLIENT_SECRET.', ['status' => $e->status]);
                    throw new StravaException(StravaException::UNAVAILABLE, $e->getMessage(), $e->status, $e->errors);
                }
                // 400 / 401 about the rider's token: it is no longer valid (app removed on Strava, or revoked).
                if (in_array($e->status, [400, 401], true)) {
                    $link->delete();
                    throw new StravaException(StravaException::UNAUTHORIZED, $e->getMessage(), $e->status, $e->errors);
                }
                throw $e;
            }

            $link->forceFill([
                'access_token' => $token['access_token'],
                'refresh_token' => $token['refresh_token'],
                'expires_at' => Carbon::createFromTimestamp((int) $token['expires_at']),
            ])->save();
        });
    }

    // ---- Shapes and texts -------------------------------------------------------------------------------

    private function statusFor(?StravaLink $link): array
    {
        return [
            'connected' => $link !== null && $link->exists,
            'athlete_name' => $link?->exists ? $link->athlete_name : '',
            'auto_upload' => $link?->exists ? (bool) $link->auto_upload : true,
        ];
    }

    private function answer(string $status, ?int $activityId = null): array
    {
        return [
            'status' => $status,
            'activity_id' => $activityId,
            'activity_url' => $activityId ? "https://www.strava.com/activities/{$activityId}" : null,
        ];
    }

    /** "Mohamed A." */
    private function athleteName(array $athlete): string
    {
        $first = trim((string) ($athlete['firstname'] ?? ''));
        $last = trim((string) ($athlete['lastname'] ?? ''));
        $name = trim($first . ($last !== '' ? ' ' . mb_substr($last, 0, 1) . '.' : ''));

        return Str::limit($name !== '' ? $name : 'Strava', 100, '');
    }

    private function activityName(Rider $rider, Ride $ride): string
    {
        return $ride->title ?: __('api.strava.ride_name', [], $rider->language ?: 'ar');
    }

    private function description(Rider $rider, Ride $ride): string
    {
        $lang = $rider->language ?: 'ar';
        $text = __('api.strava.recorded_with', [], $lang);
        if ($ride->power_source === 'gps_estimate') {
            $text .= "\n" . __('api.strava.power_estimated', [], $lang);
        }

        return $text;
    }
}
