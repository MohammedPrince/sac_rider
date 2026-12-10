<?php

namespace Tests\Feature\Api;

use App\Models\Ride;
use App\Models\Rider;
use Carbon\CarbonImmutable;

class LeaderboardTest extends ApiTestCase
{
    private function ride(Rider $rider, float $km, int $minutes, string $startedAt, array $attrs = []): void
    {
        $ride = new Ride();
        $ride->forceFill($attrs + [
            'rider_id' => $rider->id,
            'started_at' => CarbonImmutable::parse($startedAt, 'Africa/Khartoum')->utc(),
            'distance_m' => (int) round($km * 1000),
            'moving_seconds' => $minutes * 60,
            'elapsed_seconds' => $minutes * 60,
            'power_source' => 'gps_estimate',
        ])->save();
    }

    public function test_this_weeks_top_riders_by_distance_and_by_speed(): void
    {
        // Wednesday 16 Dec 2026, 10:00 in Khartoum: the Sudanese week is Sat 12 Dec – Fri 18 Dec.
        $this->travelTo(CarbonImmutable::parse('2026-12-16 10:00', 'Africa/Khartoum'));

        $me = $this->rider('approved', ['full_name' => 'Me']);
        $long = $this->rider('approved', ['full_name' => 'Long']);
        $fast = $this->rider('approved', ['full_name' => 'Fast']);
        $sprint = $this->rider('approved', ['full_name' => 'Sprint']);
        $pending = $this->rider('pending', ['full_name' => 'Pending']);
        $suspended = $this->rider('suspended', ['full_name' => 'Suspended']);

        $this->ride($long, 60, 180, '2026-12-13 06:00');     // Sunday: this week. 60 km at 20 km/h
        $this->ride($long, 40, 120, '2026-12-15 06:00');     // 100 km in total
        $this->ride($fast, 45, 90, '2026-12-15 06:00');      // 45 km at 30 km/h
        $this->ride($me, 25, 60, '2026-12-12 00:30');        // 25 km at 25 km/h, just after Saturday midnight
        $this->ride($sprint, 5, 7, '2026-12-16 07:00');      // 42.9 km/h but under 20 km: not on the speed board
        $this->ride($me, 500, 600, '2026-12-11 23:30');      // Friday of last week: not counted
        $this->ride($me, 300, 600, '2026-12-15 08:00', ['is_indoor' => true]); // indoor: not counted
        $this->ride($pending, 200, 400, '2026-12-15 06:00');
        $this->ride($suspended, 200, 400, '2026-12-15 06:00');

        $response = $this->api('GET', 'rider/leaderboard', [], $me)->assertOk();

        $response->assertJsonPath('data.week_start', '2026-12-11T22:00:00Z')
            ->assertJsonPath('data.week_end', '2026-12-18T22:00:00Z')
            ->assertJsonPath('data.min_speed_km', 20);

        $this->assertSame(['Long', 'Fast', 'Me', 'Sprint'], array_column($response->json('data.distance'), 'full_name'));
        $this->assertSame(['Fast', 'Me', 'Long'], array_column($response->json('data.speed'), 'full_name'));

        $response->assertJsonPath('data.distance.0', [
            'rank' => 1, 'rider_id' => $long->id, 'full_name' => 'Long',
            'distance_km' => 100.0, 'avg_speed_kmh' => 20.0, 'rides' => 2, 'is_me' => false,
        ]);
        $response->assertJsonPath('data.me.distance.rank', 3)
            ->assertJsonPath('data.me.distance.distance_km', 25.0)
            ->assertJsonPath('data.me.speed.rank', 2)
            ->assertJsonPath('data.me.speed.is_me', true);

        // Names only: nothing private about other riders.
        $this->assertStringNotContainsString($long->phone, $response->getContent());
    }

    public function test_only_ten_riders_are_listed_but_my_place_is_always_given(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 10:00', 'Africa/Khartoum'));

        for ($i = 1; $i <= 12; $i++) {
            $this->ride($this->rider('approved'), 30 + $i, 60, '2026-12-15 06:00');
        }
        $me = $this->rider('approved');
        $this->ride($me, 10, 60, '2026-12-15 06:00');

        $this->api('GET', 'rider/leaderboard', [], $me)
            ->assertOk()
            ->assertJsonCount(10, 'data.distance')
            ->assertJsonCount(10, 'data.speed')
            ->assertJsonPath('data.me.distance.rank', 13)
            ->assertJsonPath('data.me.speed', null); // under 20 km
    }

    public function test_an_empty_week_and_the_board_needs_a_token(): void
    {
        $me = $this->rider('pending');

        $this->api('GET', 'rider/leaderboard', [], $me)
            ->assertOk()
            ->assertJsonPath('data.distance', [])
            ->assertJsonPath('data.speed', [])
            ->assertJsonPath('data.me', ['distance' => null, 'speed' => null]);

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/rider/leaderboard')->assertUnauthorized();
    }
}
