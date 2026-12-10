<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Ride;
use App\Services\Api\RideService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RideController extends ApiController
{
    public const POWER_SOURCES = ['gps_estimate', 'power_meter', 'trainer'];

    public function __construct(protected RideService $service)
    {
    }

    /**
     * Approved riders only (rider.approved). The body is the app's saved ride as-is.
     * 201 new ride, 409 already uploaded (the existing ride in "data"; the app treats it as synced).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'string', 'max:40'],
            'started_at' => ['required', 'date'],
            'workout_id' => ['nullable', 'integer'],
            'workout_title' => ['nullable', 'string', 'max:150'],
            'distance_m' => ['required', 'numeric', 'min:0', 'max:4000000000'],
            'moving_seconds' => ['required', 'integer', 'min:0', 'max:4000000000'],
            'elapsed_seconds' => ['required', 'integer', 'min:0', 'max:4000000000'],
            'avg_speed_kmh' => ['nullable', 'numeric', 'min:0', 'lt:150'],
            'max_speed_kmh' => ['nullable', 'numeric', 'min:0', 'lt:150'],
            'avg_power' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'normalized_power' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'best_20min_power' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'zone_seconds' => ['nullable', 'array', 'size:6'],
            'zone_seconds.*' => ['integer', 'min:0'],
            'power_source' => ['required', Rule::in(self::POWER_SOURCES)],
            'avg_heart_rate' => ['nullable', 'integer', 'between:30,250'],
            'max_heart_rate' => ['nullable', 'integer', 'between:30,250'],
            'avg_cadence' => ['nullable', 'integer', 'between:0,250'],
            // Checked by hand below: wildcard rules are far too slow for ~14,000 points.
            'points' => ['nullable', 'array'],
        ]);
        $data['points'] = $this->checkedPoints($data['points'] ?? []);

        $result = $this->ensureSuccess($this->service->store($this->rider($request), $data));
        $body = ['data' => $this->rideSummary($result['ride'])];

        if ($result['duplicate']) {
            $body = ['message' => __('api.errors.duplicate_ride'), 'reason' => 'duplicate'] + $body;

            return response()->json($body, 409, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json($body, 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** [lat, lon, seconds] or [lat, lon, seconds, heart_rate, cadence, power]; 0 = no sensor value. */
    private function checkedPoints(array $points): array
    {
        foreach ($points as $i => $point) {
            $ok = is_array($point)
                && array_is_list($point)
                && in_array(count($point), [3, 6], true)
                && array_reduce($point, fn($carry, $v) => $carry && (is_int($v) || is_float($v)), true)
                && abs($point[0]) <= 90
                && abs($point[1]) <= 180
                && $point[2] >= 0;

            if (!$ok) {
                // The index only: never echo coordinates back or into logs.
                throw ValidationException::withMessages(['points' => [__('api.errors.points_invalid', ['index' => $i])]]);
            }
        }

        return array_values($points);
    }

    private function rideSummary(Ride $ride): array
    {
        return ['id' => $ride->id, 'client_ride_id' => $ride->client_ride_id];
    }
}
