<?php

namespace App\Repositories\Api;

use App\Models\Ride;
use App\Models\Rider;
use App\Models\Workout;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Rides uploaded by the app. Uploads can repeat (offline retries): the rider + the app's ride id is unique.
 * GPS points show where a rider lives: they go to the private disk only, never to logs.
 */
class RideRepository
{
    public const DISK = 'local';

    public function findByClientId(Rider $rider, string $clientRideId): ?Ride
    {
        return Ride::withTrashed()
            ->where('rider_id', $rider->id)
            ->where('client_ride_id', $clientRideId)
            ->first();
    }

    /** @return array{success: bool, ride?: Ride, duplicate?: bool} */
    public function store(Rider $rider, array $data): array
    {
        if ($existing = $this->findByClientId($rider, $data['id'])) {
            return ['success' => true, 'duplicate' => true, 'ride' => $existing];
        }

        $points = $data['points'] ?? [];
        $workoutId = $data['workout_id'] ?? null;
        // A workout deleted since the ride was recorded: keep the ride, drop the link.
        if ($workoutId && !Workout::whereKey($workoutId)->exists()) {
            $workoutId = null;
        }

        $path = null;
        try {
            $ride = DB::transaction(function () use ($rider, $data, $points, $workoutId, &$path) {
                $ride = Ride::create([
                    'rider_id' => $rider->id,
                    'client_ride_id' => $data['id'],
                    'workout_id' => $workoutId,
                    'title' => $data['workout_title'] ?? null,
                    'started_at' => Carbon::parse($data['started_at'])->utc(),
                    'distance_m' => (int) round($data['distance_m']),
                    'moving_seconds' => $data['moving_seconds'],
                    'elapsed_seconds' => $data['elapsed_seconds'],
                    'avg_speed_kmh' => $data['avg_speed_kmh'] ?? null,
                    'max_speed_kmh' => $data['max_speed_kmh'] ?? null,
                    'avg_power' => $data['avg_power'] ?? null,
                    'normalized_power' => $data['normalized_power'] ?? null,
                    'best_20min_power' => $data['best_20min_power'] ?? null,
                    'zone_seconds' => $data['zone_seconds'] ?? null,
                    'power_source' => $data['power_source'],
                    'avg_hr' => $data['avg_heart_rate'] ?? null,
                    'max_hr' => $data['max_heart_rate'] ?? null,
                    'avg_cadence' => $data['avg_cadence'] ?? null,
                    'is_indoor' => count($points) < 2,
                ]);

                if ($points) {
                    $path = "rides/{$rider->id}/{$ride->id}.json.gz";
                    $written = Storage::disk(self::DISK)->put($path, gzencode(json_encode($points, JSON_PRESERVE_ZERO_FRACTION), 6));
                    if (!$written) {
                        throw new \RuntimeException('Could not store the ride points.');
                    }
                    $ride->forceFill(['stream_path' => $path])->save();
                }

                return $ride;
            });

            return ['success' => true, 'duplicate' => false, 'ride' => $ride];
        } catch (UniqueConstraintViolationException) {
            // The same ride arrived twice at the same moment.
            $this->forgetPoints($path);

            return ['success' => true, 'duplicate' => true, 'ride' => $this->findByClientId($rider, $data['id'])];
        } catch (Throwable $e) {
            $this->forgetPoints($path);
            report($e);

            return ['success' => false];
        }
    }

    /** The stored GPS points of a ride ([] for indoor rides or a missing file). */
    public function loadPoints(Ride $ride): array
    {
        if (!$ride->stream_path || !Storage::disk(self::DISK)->exists($ride->stream_path)) {
            return [];
        }

        $json = gzdecode((string) Storage::disk(self::DISK)->get($ride->stream_path));

        return $json === false ? [] : (array) json_decode($json, true);
    }

    private function forgetPoints(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
