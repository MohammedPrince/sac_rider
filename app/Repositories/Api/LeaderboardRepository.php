<?php

namespace App\Repositories\Api;

use App\Models\Ride;
use App\Models\Rider;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * This week's club leaderboard for the app's home screen (RIDER_API.md 4.10). Read only.
 *
 * - The week runs Saturday 00:00 to Friday 24:00 in Sudan time, as the week is counted in Sudan (rides are stored
 *   in UTC). Training plans keep their Monday-to-Sunday days; this is only the leaderboard week.
 * - Outdoor rides of approved riders only: indoor distance is virtual and its speed is not comparable.
 * - Distance board: total km. Speed board: average moving speed over the week (total distance / total moving time),
 *   only for riders with at least MIN_SPEED_KM this week, so one short fast ride does not win.
 * - Only the name is shown to other riders: no phone, email or route.
 */
class LeaderboardRepository
{
    public const TIMEZONE = 'Africa/Khartoum';

    /** The Sudanese week starts on Saturday. */
    public const WEEK_STARTS_ON = CarbonInterface::SATURDAY;

    public const SIZE = 10;

    /** Km a rider needs this week to be on the speed board. */
    public const MIN_SPEED_KM = 20;

    public function thisWeek(Rider $me): array
    {
        $start = CarbonImmutable::now(self::TIMEZONE)->startOfWeek(self::WEEK_STARTS_ON);
        $end = $start->addWeek();

        $rows = Ride::query()
            ->join('tbl_riders', 'tbl_riders.id', '=', 'tbl_rides.rider_id')
            ->where('tbl_riders.status', 'approved')
            ->whereNull('tbl_riders.deleted_at')
            ->where('tbl_rides.is_indoor', false)
            ->where('tbl_rides.started_at', '>=', $start->utc())
            ->where('tbl_rides.started_at', '<', $end->utc())
            ->groupBy('tbl_rides.rider_id', 'tbl_riders.full_name')
            ->select([
                'tbl_rides.rider_id',
                'tbl_riders.full_name',
                DB::raw('SUM(tbl_rides.distance_m) as distance_m'),
                DB::raw('SUM(tbl_rides.moving_seconds) as moving_seconds'),
                DB::raw('COUNT(*) as rides'),
            ])
            ->get()
            ->map(fn($row) => [
                'rider_id' => (int) $row->rider_id,
                'full_name' => $row->full_name,
                'distance_m' => (int) $row->distance_m,
                'moving_seconds' => (int) $row->moving_seconds,
                'rides' => (int) $row->rides,
            ])
            ->filter(fn($row) => $row['distance_m'] > 0);

        $byDistance = $this->ranked(
            $rows->sortBy([['distance_m', 'desc'], ['moving_seconds', 'asc'], ['rider_id', 'asc']]),
            $me,
        );
        $bySpeed = $this->ranked(
            $rows->filter(fn($r) => $r['distance_m'] >= self::MIN_SPEED_KM * 1000 && $r['moving_seconds'] > 0)
                ->sortBy([
                    fn($a, $b) => $this->speed($b) <=> $this->speed($a),
                    ['distance_m', 'desc'],
                    ['rider_id', 'asc'],
                ]),
            $me,
        );

        return [
            'week_start' => $start,
            'week_end' => $end,
            'min_speed_km' => self::MIN_SPEED_KM,
            'distance' => $byDistance->take(self::SIZE)->values()->all(),
            'speed' => $bySpeed->take(self::SIZE)->values()->all(),
            // The signed-in rider's own place, also when outside the top 10 (null: not on that board).
            'me' => [
                'distance' => $byDistance->firstWhere('is_me', true),
                'speed' => $bySpeed->firstWhere('is_me', true),
            ],
        ];
    }

    /** Numbers each row 1, 2, 3… in the given order and adds km, km/h and is_me. */
    private function ranked(Collection $rows, Rider $me): Collection
    {
        return $rows->values()->map(fn($row, $i) => [
            'rank' => $i + 1,
            'rider_id' => $row['rider_id'],
            'full_name' => $row['full_name'],
            'distance_km' => round($row['distance_m'] / 1000, 1),
            'avg_speed_kmh' => $row['moving_seconds'] > 0 ? round($this->speed($row), 1) : null,
            'rides' => $row['rides'],
            'is_me' => $row['rider_id'] === $me->id,
        ]);
    }

    private function speed(array $row): float
    {
        return $row['moving_seconds'] > 0 ? $row['distance_m'] / $row['moving_seconds'] * 3.6 : 0.0;
    }
}
