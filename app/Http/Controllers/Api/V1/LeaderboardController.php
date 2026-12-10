<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Api\LeaderboardService;
use App\Support\ApiDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaderboardController extends ApiController
{
    public function __construct(protected LeaderboardService $service)
    {
    }

    /** GET /rider/leaderboard: this week's top 10 by distance and by average speed (RIDER_API.md 4.10). */
    public function index(Request $request): JsonResponse
    {
        $board = $this->service->thisWeek($this->rider($request));

        return $this->data([
            'week_start' => ApiDate::dateTime($board['week_start']),
            'week_end' => ApiDate::dateTime($board['week_end']),
            'min_speed_km' => $board['min_speed_km'],
            'distance' => $board['distance'],
            'speed' => $board['speed'],
            'me' => $board['me'],
        ]);
    }
}
