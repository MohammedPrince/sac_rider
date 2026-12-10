<?php

namespace Tests\Feature\Api;

use App\Jobs\FinishStravaUpload;
use App\Models\Ride;
use App\Models\Rider;
use App\Models\StravaLink;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

class StravaApiTest extends ApiTestCase
{
    private const TOKEN_URL = 'https://www.strava.com/oauth/token';

    private const UPLOADS_URL = 'https://www.strava.com/api/v3/uploads';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.strava.client_id' => '12345', 'services.strava.client_secret' => 'club-secret']);
        Storage::fake('local');
        Sleep::fake();
        Queue::fake();
        Http::preventStrayRequests();
    }

    private function link(Rider $rider, array $attrs = []): StravaLink
    {
        return StravaLink::create($attrs + [
            'rider_id' => $rider->id,
            'athlete_id' => 777,
            'athlete_name' => 'Mohamed A.',
            'access_token' => 'access-1',
            'refresh_token' => 'refresh-1',
            'expires_at' => now()->addHours(5),
            'scope' => 'read,activity:write',
        ]);
    }

    /** Uploads a ride through the API first, as the app does. */
    private function storedRide(Rider $rider, array $overrides = []): Ride
    {
        $this->api('POST', 'rider/rides', $overrides + [
            'id' => '1765170900000',
            'started_at' => '2026-12-08T04:15:00Z',
            'workout_title' => 'Tempo 3 × 10',
            'distance_m' => 31250.4,
            'moving_seconds' => 3540,
            'elapsed_seconds' => 3720,
            'power_source' => 'gps_estimate',
            'points' => [[19.6012345, 37.2154321, 0.0], [19.6012901, 37.2154876, 1.0, 152, 88, 210]],
        ], $rider)->assertCreated();

        return Ride::where('rider_id', $rider->id)->latest('id')->firstOrFail();
    }

    // ---- Connection -------------------------------------------------------------------------------------

    public function test_pending_riders_cannot_use_strava(): void
    {
        $this->api('GET', 'rider/strava', [], $this->rider('pending'))
            ->assertForbidden()->assertJsonPath('reason', 'not_approved');
    }

    public function test_status_when_not_connected(): void
    {
        $this->api('GET', 'rider/strava', [], $this->rider())
            ->assertOk()
            ->assertExactJson(['data' => ['connected' => false, 'athlete_name' => '', 'auto_upload' => true]]);
    }

    public function test_authorize_gives_the_mobile_login_url_with_a_single_use_state(): void
    {
        $rider = $this->rider();

        $url = $this->api('POST', 'rider/strava/authorize', [], $rider)->assertOk()->json('data.url');

        $this->assertStringStartsWith('https://www.strava.com/oauth/mobile/authorize?client_id=12345&redirect_uri=sacrider%3A%2F%2Flocalhost%2Fstrava&response_type=code&approval_prompt=auto&scope=activity%3Awrite%2Cread&state=', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertGreaterThanOrEqual(32, strlen($query['state']));
        $this->assertSame($rider->id, Cache::get('strava_state:' . $query['state']));
        $this->assertStringNotContainsString('club-secret', $url);
    }

    public function test_authorize_without_the_club_app_configured_is_unavailable(): void
    {
        config(['services.strava.client_id' => null]);

        $this->api('POST', 'rider/strava/authorize', [], $this->rider())
            ->assertStatus(503)->assertJsonPath('reason', 'strava_unavailable');
    }

    public function test_connect_exchanges_the_code_and_stores_the_tokens_encrypted(): void
    {
        $rider = $this->rider();
        Cache::put('strava_state:good-state', $rider->id, 600);
        Http::fake([self::TOKEN_URL => Http::response([
            'access_token' => 'access-new', 'refresh_token' => 'refresh-new', 'expires_at' => now()->addHours(6)->timestamp,
            'athlete' => ['id' => 4242, 'firstname' => 'Mohamed', 'lastname' => 'Ahmed'],
        ])]);

        $this->api('POST', 'rider/strava/connect', ['code' => 'abc', 'state' => 'good-state', 'scope' => 'read,activity:write'], $rider)
            ->assertOk()
            ->assertExactJson(['data' => ['connected' => true, 'athlete_name' => 'Mohamed A.', 'auto_upload' => true]]);

        Http::assertSent(fn(Request $r) => $r->url() === self::TOKEN_URL
            && $r['code'] === 'abc' && $r['grant_type'] === 'authorization_code'
            && $r['client_id'] === '12345' && $r['client_secret'] === 'club-secret');

        $link = $rider->stravaLink()->firstOrFail();
        $this->assertSame(4242, (int) $link->athlete_id);
        $this->assertSame('access-new', $link->access_token);
        $raw = DB::table('tbl_strava_links')->first();
        $this->assertNotSame('access-new', $raw->access_token);
        $this->assertNotSame('refresh-new', $raw->refresh_token);
        $this->assertNull(Cache::get('strava_state:good-state'), 'The state is single use.');
    }

    public function test_connect_refuses_an_unknown_used_or_someone_elses_state(): void
    {
        $rider = $this->rider();
        Cache::put('strava_state:other', $this->rider()->id, 600);

        foreach (['unknown', 'other', 'other'] as $state) {
            $this->api('POST', 'rider/strava/connect', ['code' => 'abc', 'state' => $state, 'scope' => 'read,activity:write'], $rider)
                ->assertUnprocessable()->assertJsonPath('reason', 'strava_state');
        }
        Http::assertNothingSent();
    }

    public function test_connect_needs_the_upload_permission(): void
    {
        $rider = $this->rider();
        Cache::put('strava_state:s', $rider->id, 600);

        $this->api('POST', 'rider/strava/connect', ['code' => 'abc', 'state' => 's', 'scope' => 'read'], $rider)
            ->assertUnprocessable()->assertJsonPath('reason', 'strava_scope');
    }

    public function test_connect_when_strava_fails_is_bad_gateway(): void
    {
        $rider = $this->rider();
        Cache::put('strava_state:s', $rider->id, 600);
        Http::fake([self::TOKEN_URL => Http::response(['message' => 'Bad Request'], 400)]);

        $this->api('POST', 'rider/strava/connect', ['code' => 'abc', 'state' => 's', 'scope' => 'read,activity:write'], $rider)
            ->assertStatus(502)->assertJsonPath('reason', 'strava_unavailable');
        $this->assertNull($rider->stravaLink()->first());
    }

    public function test_auto_upload_is_stored(): void
    {
        $rider = $this->rider();
        $this->link($rider);

        $this->api('PATCH', 'rider/strava', ['auto_upload' => false], $rider)
            ->assertOk()->assertJsonPath('data.auto_upload', false)->assertJsonPath('data.connected', true);
        $this->assertFalse($rider->stravaLink()->first()->auto_upload);
    }

    public function test_disconnect_revokes_both_tokens_with_the_club_credentials(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        Http::fake(['https://www.strava.com/oauth/revoke' => Http::response('', 200)]);

        $this->api('DELETE', 'rider/strava', [], $rider)->assertOk()->assertExactJson(['data' => null]);

        $basic = 'Basic ' . base64_encode('12345:club-secret');
        Http::assertSent(fn(Request $r) => $r->hasHeader('Authorization', $basic)
            && $r['token'] === 'refresh-1' && $r['token_type_hint'] === 'refresh_token');
        Http::assertSent(fn(Request $r) => $r['token'] === 'access-1' && $r['token_type_hint'] === 'access_token');
        $this->assertNull($rider->stravaLink()->first());
    }

    public function test_disconnect_forgets_the_link_even_if_strava_fails(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        Http::fake(['https://www.strava.com/oauth/revoke' => Http::response([], 503)]);

        $this->api('DELETE', 'rider/strava', [], $rider)->assertOk();
        $this->assertNull($rider->stravaLink()->first());
    }

    public function test_a_wrong_club_secret_does_not_unlink_riders(): void
    {
        $rider = $this->rider();
        $this->link($rider, ['expires_at' => now()->subMinute()]);
        Http::fake([self::TOKEN_URL => Http::response([
            'message' => 'Bad Request', 'errors' => [['resource' => 'Application', 'field' => 'client_secret', 'code' => 'invalid']],
        ], 400)]);

        $this->api('GET', 'rider/strava', [], $rider)->assertOk()->assertJsonPath('data.connected', true);
        $this->assertNotNull($rider->stravaLink()->first());
    }

    public function test_an_invalid_refresh_token_unlinks_the_rider(): void
    {
        $rider = $this->rider();
        $this->link($rider, ['expires_at' => now()->subMinute()]);
        Http::fake([self::TOKEN_URL => Http::response([
            'message' => 'Bad Request', 'errors' => [['resource' => 'RefreshToken', 'field' => 'refresh_token', 'code' => 'invalid']],
        ], 400)]);

        $this->api('GET', 'rider/strava', [], $rider)->assertOk()->assertJsonPath('data.connected', false);
        $this->assertNull($rider->stravaLink()->first());
    }

    public function test_an_expiring_token_is_refreshed_and_the_new_refresh_token_kept(): void
    {
        $rider = $this->rider();
        $this->link($rider, ['expires_at' => now()->addMinutes(2)]);
        Http::fake([self::TOKEN_URL => Http::response([
            'access_token' => 'access-2', 'refresh_token' => 'refresh-2', 'expires_at' => now()->addHours(6)->timestamp,
        ])]);

        $this->api('GET', 'rider/strava', [], $rider)->assertOk()->assertJsonPath('data.connected', true);

        Http::assertSent(fn(Request $r) => $r['grant_type'] === 'refresh_token' && $r['refresh_token'] === 'refresh-1');
        $this->assertSame('refresh-2', $rider->stravaLink()->first()->refresh_token);
    }

    public function test_a_refused_refresh_means_the_rider_removed_the_app_on_strava(): void
    {
        $rider = $this->rider();
        $this->link($rider, ['expires_at' => now()->subMinute()]);
        Http::fake([self::TOKEN_URL => Http::response(['message' => 'Authorization Error'], 401)]);

        $this->api('GET', 'rider/strava', [], $rider)->assertOk()->assertJsonPath('data.connected', false);
        $this->assertNull($rider->stravaLink()->first());
    }

    // ---- Ride upload ------------------------------------------------------------------------------------

    public function test_an_outdoor_ride_is_uploaded_as_gpx(): void
    {
        $rider = $this->rider('approved', ['language' => 'en']);
        $this->link($rider);
        $ride = $this->storedRide($rider);
        Http::fake([
            self::UPLOADS_URL => Http::response(['id' => 99, 'status' => 'Your activity is still being processed.', 'error' => null, 'activity_id' => null], 201),
            self::UPLOADS_URL . '/99' => Http::response(['id' => 99, 'error' => null, 'activity_id' => 1234567890]),
        ]);

        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertOk()
            ->assertExactJson(['data' => [
                'status' => 'uploaded', 'activity_id' => 1234567890, 'activity_url' => 'https://www.strava.com/activities/1234567890',
            ]]);

        Http::assertSent(function (Request $r) use ($rider) {
            if ($r->url() !== self::UPLOADS_URL) {
                return false;
            }
            $parts = collect($r->data())->keyBy('name');
            $gpx = $parts['file']['contents'];

            return $r->hasHeader('Authorization', 'Bearer access-1')
                && $parts['data_type']['contents'] === 'gpx'
                && $parts['trainer']['contents'] === '0'
                && $parts['name']['contents'] === 'Tempo 3 × 10'
                && $parts['external_id']['contents'] === "sac-{$rider->id}-1765170900000.gpx"
                && str_contains($parts['description']['contents'], 'Power estimated from GPS speed')
                && str_contains($gpx, '<trkpt lat="19.6012345" lon="37.2154321"><time>2026-12-08T04:15:00.000Z</time></trkpt>')
                && str_contains($gpx, '<time>2026-12-08T04:15:01.000Z</time><extensions><power>210</power><gpxtpx:TrackPointExtension><gpxtpx:hr>152</gpxtpx:hr><gpxtpx:cad>88</gpxtpx:cad></gpxtpx:TrackPointExtension></extensions>');
        });

        $ride->refresh();
        $this->assertSame(99, (int) $ride->strava_upload_id);
        $this->assertSame(1234567890, (int) $ride->strava_activity_id);

        // Asked again: the stored answer, nothing sent to Strava.
        Http::fake();
        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertOk()->assertJsonPath('data.status', 'uploaded');
        Http::assertNothingSent();
    }

    public function test_a_ride_strava_already_has_is_a_duplicate_with_its_link(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        $ride = $this->storedRide($rider);
        Http::fake([
            self::UPLOADS_URL => Http::response(['id' => 99, 'error' => null, 'activity_id' => null], 201),
            self::UPLOADS_URL . '/99' => Http::response(['id' => 99, 'error' => "sac-1.gpx duplicate of <a href='/activities/555' target='_blank'>activity 555</a>", 'activity_id' => null]),
        ]);

        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertOk()
            ->assertJsonPath('data.status', 'duplicate')
            ->assertJsonPath('data.activity_url', 'https://www.strava.com/activities/555');
    }

    public function test_a_file_strava_rejects_is_422_with_stravas_words_and_can_be_sent_again(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        $ride = $this->storedRide($rider);
        Http::fake([
            self::UPLOADS_URL => Http::response(['id' => 99, 'error' => 'Time information is missing from file.', 'activity_id' => null], 201),
        ]);

        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'strava_rejected')
            ->assertJsonPath('message', 'Time information is missing from file.');
        $this->assertNull($ride->refresh()->strava_upload_id);
    }

    public function test_an_upload_refused_with_400_shows_stravas_reason_without_html(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        $ride = $this->storedRide($rider);
        Http::fake([self::UPLOADS_URL => Http::response([
            'id' => null, 'status' => 'There was an error processing your activity.',
            'error' => 'Improperly formatted data. &lt;b&gt;Line 3&lt;/b&gt;', 'activity_id' => null,
        ], 400)]);

        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'strava_rejected')
            ->assertJsonPath('message', 'Improperly formatted data. Line 3');
    }

    public function test_an_activity_deleted_on_strava_while_processing_can_be_sent_again(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        $ride = $this->storedRide($rider);
        Http::fake([
            self::UPLOADS_URL => Http::response(['id' => 99, 'error' => null, 'activity_id' => null], 201),
            self::UPLOADS_URL . '/99' => Http::response(['id' => 99, 'error' => null, 'status' => 'The created activity has been deleted.', 'activity_id' => null]),
        ]);

        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'strava_rejected')
            ->assertJsonPath('message', 'The created activity has been deleted.');
        $this->assertNull($ride->refresh()->strava_upload_id);
        Queue::assertNothingPushed();
    }

    public function test_a_slow_upload_answers_processing_and_a_job_finishes_it(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        $ride = $this->storedRide($rider);
        // Still processing for every poll in the request (~30 s), done on the job's first look.
        $polls = count(config('services.strava.poll_schedule'));
        $status = Http::sequence();
        for ($i = 0; $i < $polls; $i++) {
            $status->push(['id' => 99, 'error' => null, 'activity_id' => null]);
        }
        $status->push(['id' => 99, 'error' => null, 'activity_id' => 31337]);
        Http::fake([
            self::UPLOADS_URL => Http::response(['id' => 99, 'error' => null, 'activity_id' => null], 201),
            self::UPLOADS_URL . '/99' => $status,
        ]);

        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertOk()
            ->assertExactJson(['data' => ['status' => 'processing', 'activity_id' => null, 'activity_url' => null]]);

        Queue::assertPushed(FinishStravaUpload::class, fn($job) => $job->rideId === $ride->id);
        Sleep::assertSleptTimes($polls);
        Sleep::assertSequence(array_map(fn($s) => Sleep::for($s)->seconds(), config('services.strava.poll_schedule')));

        (new FinishStravaUpload($ride->id))->handle(app(\App\Repositories\Api\StravaRepository::class));
        $this->assertSame(31337, (int) $ride->refresh()->strava_activity_id);
    }

    public function test_an_indoor_ride_is_a_manual_trainer_activity(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        $ride = $this->storedRide($rider, ['points' => [], 'power_source' => 'trainer']);
        Http::fake(['https://www.strava.com/api/v3/activities' => Http::response(['id' => 888], 201)]);

        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertOk()->assertJsonPath('data.status', 'uploaded')->assertJsonPath('data.activity_id', 888);

        Http::assertSent(fn(Request $r) => $r->url() === 'https://www.strava.com/api/v3/activities'
            && $r['sport_type'] === 'VirtualRide'
            && (string) $r['trainer'] === '1'
            && $r['elapsed_time'] === 3720
            && $r['distance'] === 31250
            // 04:15 UTC is 06:15 in Khartoum.
            && $r['start_date_local'] === '2026-12-08T06:15:00');
    }

    public function test_upload_errors(): void
    {
        $rider = $this->rider();
        $ride = $this->storedRide($rider);

        $this->api('POST', 'rider/rides/nope/strava', [], $rider)->assertNotFound();
        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertStatus(409)->assertJsonPath('reason', 'strava_not_connected');
        // Another rider's ride is not found.
        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $this->rider())->assertNotFound();
    }

    public function test_strava_down_or_rate_limited_is_503(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        $ride = $this->storedRide($rider);

        foreach ([429, 503] as $status) {
            Http::fake([self::UPLOADS_URL => Http::response(['message' => 'Rate Limit Exceeded'], $status)]);
            $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
                ->assertStatus(503)->assertJsonPath('reason', 'strava_unavailable');
        }
    }

    public function test_a_revoked_token_disconnects_the_rider(): void
    {
        $rider = $this->rider();
        $this->link($rider);
        $ride = $this->storedRide($rider);
        Http::fake([self::UPLOADS_URL => Http::response(['message' => 'Authorization Error'], 401)]);

        $this->api('POST', "rider/rides/{$ride->client_ride_id}/strava", [], $rider)
            ->assertStatus(409)->assertJsonPath('reason', 'strava_not_connected');
        $this->assertNull($rider->stravaLink()->first());
    }

    public function test_the_api_never_returns_strava_tokens(): void
    {
        $rider = $this->rider();
        $this->link($rider);

        foreach ([['GET', 'rider/strava'], ['GET', 'rider/main-data'], ['GET', 'rider/profile']] as [$method, $uri]) {
            $body = $this->api($method, $uri, [], $rider)->assertOk()->getContent();
            $this->assertStringNotContainsString('access-1', $body);
            $this->assertStringNotContainsString('refresh-1', $body);
        }
    }
}
