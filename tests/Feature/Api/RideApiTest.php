<?php

namespace Tests\Feature\Api;

use App\Models\Ride;
use Illuminate\Support\Facades\Storage;

class RideApiTest extends ApiTestCase
{
    private function ride(array $overrides = []): array
    {
        return $overrides + [
            'id' => '1765170900000',
            'started_at' => '2026-12-08T04:15:00Z',
            'workout_id' => null,
            'workout_title' => 'Tempo 3 × 10',
            'distance_m' => 31250.4,
            'moving_seconds' => 3540,
            'elapsed_seconds' => 3720,
            'avg_speed_kmh' => 31.8,
            'max_speed_kmh' => 46.2,
            'avg_power' => 182,
            'normalized_power' => 195,
            'best_20min_power' => 201,
            'zone_seconds' => [300, 1200, 1500, 400, 120, 20],
            'power_source' => 'power_meter',
            'avg_heart_rate' => 151,
            'max_heart_rate' => 178,
            'avg_cadence' => 88,
            'points' => [[19.6012345, 37.2154321, 0.0], [19.6012901, 37.2154876, 1.0, 152, 88, 210]],
            'synced' => false,
        ];
    }

    public function test_an_approved_rider_uploads_a_ride_with_its_route_stored_privately(): void
    {
        Storage::fake('local');
        $rider = $this->rider();
        $workout = $this->workout();

        $response = $this->api('POST', 'rider/rides', $this->ride(['workout_id' => $workout->id]), $rider)
            ->assertCreated()
            ->assertJsonPath('data.client_ride_id', '1765170900000');

        $ride = Ride::findOrFail($response->json('data.id'));
        $this->assertSame($rider->id, $ride->rider_id);
        $this->assertSame($workout->id, $ride->workout_id);
        $this->assertSame('Tempo 3 × 10', $ride->title);
        $this->assertSame('2026-12-08 04:15:00', $ride->started_at->format('Y-m-d H:i:s'));
        $this->assertSame(31250, $ride->distance_m);
        $this->assertSame(201, $ride->best_20min_power);
        $this->assertSame([300, 1200, 1500, 400, 120, 20], $ride->zone_seconds);
        $this->assertSame(151, $ride->avg_hr);
        $this->assertFalse($ride->is_indoor);

        $this->assertSame("rides/{$rider->id}/{$ride->id}.json.gz", $ride->stream_path);
        $points = json_decode(gzdecode(Storage::disk('local')->get($ride->stream_path)), true);
        // assertEquals: the test client sends 1.0 as 1.
        $this->assertEquals($this->ride()['points'], $points);
    }

    public function test_uploading_the_same_ride_twice_answers_409_with_the_existing_ride(): void
    {
        Storage::fake('local');
        $rider = $this->rider();

        $id = $this->api('POST', 'rider/rides', $this->ride(), $rider)->assertCreated()->json('data.id');

        $this->api('POST', 'rider/rides', $this->ride(), $rider)
            ->assertStatus(409)
            ->assertJsonPath('reason', 'duplicate')
            ->assertJsonPath('data', ['id' => $id, 'client_ride_id' => '1765170900000']);

        $this->assertSame(1, Ride::count());

        // Another rider may have the same app id.
        $this->api('POST', 'rider/rides', $this->ride(), $this->rider())->assertCreated();
    }

    public function test_an_indoor_ride_has_no_route_and_a_deleted_workout_is_dropped(): void
    {
        Storage::fake('local');

        $id = $this->api('POST', 'rider/rides', $this->ride(['points' => [], 'workout_id' => 99999, 'power_source' => 'trainer']), $this->rider())
            ->assertCreated()->json('data.id');

        $ride = Ride::findOrFail($id);
        $this->assertTrue($ride->is_indoor);
        $this->assertNull($ride->stream_path);
        $this->assertNull($ride->workout_id);
    }

    public function test_pending_riders_cannot_upload(): void
    {
        $this->api('POST', 'rider/rides', $this->ride(), $this->rider('pending'))
            ->assertForbidden()->assertJsonPath('reason', 'not_approved');
    }

    public function test_ride_values_are_checked(): void
    {
        $this->api('POST', 'rider/rides', $this->ride([
            'power_source' => 'magic', 'zone_seconds' => [1, 2], 'avg_speed_kmh' => 200, 'avg_heart_rate' => 10,
        ]), $this->rider())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['power_source', 'zone_seconds', 'avg_speed_kmh', 'avg_heart_rate']);
    }

    public function test_bad_points_are_rejected_without_echoing_them(): void
    {
        $this->api('POST', 'rider/rides', $this->ride(['points' => [[19.6, 37.2, 0], [19.6, 'x', 1]]]), $this->rider())
            ->assertUnprocessable()
            ->assertJsonPath('errors.points.0', __('api.errors.points_invalid', ['index' => 1], 'en'));
    }
}
