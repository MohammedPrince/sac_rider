<?php

namespace App\Repositories\Admin;

use App\Models\Group;
use App\Models\PlanAssignment;
use App\Models\Ride;
use App\Models\Rider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rider performance reports, built from the rides riders upload.
 *
 * Rules that apply everywhere:
 * - Power from GPS (power_source gps_estimate) is an estimate. Measured power (power meter / trainer) wins when a
 *   rider has both; anything taken from estimates is flagged so the panel can label it.
 * - Estimated FTP = 95 % of the best 20-minute power in the period (the standard 20-minute test).
 * - Plan adherence: a planned session counts as done when the rider rode that workout within a day of its date.
 *   Plan dates: Monday of the start week + (week - 1) * 7 + (day - 1), the same as the app.
 * - Zone seconds are the app's 6 power zones (Z1-Z6).
 */
class ReportRepository
{
    public const ZONES = ['z1', 'z2', 'z3', 'z4', 'z5', 'z6'];
    private const RIDE_COLUMNS = [
        'id', 'rider_id', 'workout_id', 'title', 'started_at', 'distance_m', 'moving_seconds', 'avg_speed_kmh',
        'max_speed_kmh', 'avg_power', 'normalized_power', 'best_20min_power', 'zone_seconds', 'power_source',
        'avg_hr', 'max_hr', 'avg_cadence', 'is_indoor',
    ];

    /** The period from the filter, clamped: at most 1 year, never in the future. */
    public function period(?string $from, ?string $to): array
    {
        $end = rescue(fn() => $to ? Carbon::parse($to) : null, null, false) ?? now();
        $end = $end->copy()->min(now())->endOfDay();
        $start = rescue(fn() => $from ? Carbon::parse($from) : null, null, false) ?? $end->copy()->subWeeks(12)->addDay();
        $start = $start->copy()->startOfDay();
        if ($start->gt($end)) {
            $start = $end->copy()->startOfDay();
        }
        if ($start->lt($end->copy()->subYear())) {
            $start = $end->copy()->subYear()->startOfDay();
        }

        return [$start, $end];
    }

    public function groupOptions(): Collection
    {
        return Group::orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
    }

    /** The whole club (or one group) over a period: totals, weeks, zones, one row per rider, who stopped riding. */
    public function clubReport(Carbon $from, Carbon $to, ?int $groupId): array
    {
        $riders = Rider::query()
            ->where('status', 'approved')
            ->when($groupId, fn($q) => $q->whereHas('groups', fn($g) => $g->where('tbl_groups.id', $groupId)))
            ->with('groups:id,name_en,name_ar')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'ftp_watts', 'weight_kg', 'threshold_hr', 'status']);

        $rides = Ride::query()
            ->whereIn('rider_id', $riders->pluck('id'))
            ->whereBetween('started_at', [$from, $to])
            ->orderBy('started_at')
            ->get(self::RIDE_COLUMNS);

        $byRider = $rides->groupBy('rider_id');
        $weeks = $this->weekStarts($from, $to);
        $planned = $this->plannedSessions($riders, $from, $to);
        $lastRides = Ride::query()
            ->whereIn('rider_id', $riders->pluck('id'))
            ->selectRaw('rider_id, MAX(started_at) as last_at')
            ->groupBy('rider_id')
            ->pluck('last_at', 'rider_id');

        $rows = $riders->map(function (Rider $rider) use ($byRider, $weeks, $planned, $lastRides) {
            $mine = $byRider->get($rider->id, collect());
            $summary = $this->summary($mine);
            $activeWeeks = $mine->map(fn(Ride $r) => $r->started_at->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->toDateString())->unique()->count();
            $plan = $this->adherence($planned[$rider->id] ?? [], $mine);

            return $summary + [
                'rider' => $rider,
                'active_weeks' => $activeWeeks,
                'consistency' => count($weeks) ? (int) round($activeWeeks / count($weeks) * 100) : 0,
                'plan_planned' => $plan['planned'],
                'plan_done' => $plan['done'],
                'plan_pct' => $plan['pct'],
                'last_ride_at' => isset($lastRides[$rider->id]) ? Carbon::parse($lastRides[$rider->id]) : null,
                'ftp_suggestion' => $this->ftpSuggestion($rider->ftp_watts, $summary['est_ftp'], $summary['best_20_estimated']),
            ];
        });

        $inactiveSince = now()->subDays(14);

        return [
            'totals' => $this->summary($rides) + [
                'riders' => $riders->count(),
                'active_riders' => $byRider->count(),
                'rides_per_rider_week' => $byRider->count() && count($weeks)
                    ? round($rides->count() / $byRider->count() / count($weeks), 1) : 0,
            ],
            'weeks' => $this->weekly($rides, $weeks),
            'zones' => $this->zones($rides),
            'rows' => $rows,
            'inactive' => $rows->filter(fn($r) => !$r['last_ride_at'] || $r['last_ride_at']->lt($inactiveSince))->values(),
            'planned_total' => $rows->sum('plan_planned'),
            'planned_done' => $rows->sum('plan_done'),
        ];
    }

    /** One rider over a period: totals, weeks, power trend, zones, personal bests, plan sessions, rides. */
    public function riderReport(int $riderId, Carbon $from, Carbon $to): array
    {
        $rider = Rider::with(['groups:id,name_en,name_ar'])->findOrFail($riderId);

        $rides = Ride::query()
            ->where('rider_id', $rider->id)
            ->whereBetween('started_at', [$from, $to])
            ->with('workout:id,title_en,title_ar')
            ->orderBy('started_at')
            ->get(self::RIDE_COLUMNS);

        $weeks = $this->weekStarts($from, $to);
        $sessions = $this->plannedSessions(collect([$rider]), $from, $to)[$rider->id] ?? [];
        $summary = $this->summary($rides);

        // Power per week: best 20 minutes and average power, measured and estimated apart.
        $powerWeeks = collect($weeks)->map(function (Carbon $week) use ($rides) {
            $inWeek = $rides->filter(fn(Ride $r) => $r->started_at->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->equalTo($week));
            $measured = $inWeek->where('power_source', '!=', 'gps_estimate');
            $estimated = $inWeek->where('power_source', 'gps_estimate');

            return [
                'week' => $week,
                'best_20_measured' => (int) $measured->max('best_20min_power') ?: null,
                'best_20_estimated' => (int) $estimated->max('best_20min_power') ?: null,
                'avg_hr' => $this->weightedAverage($inWeek, 'avg_hr'),
            ];
        })->all();

        $plan = $this->adherence($sessions, $rides);

        return [
            'rider' => $rider,
            'totals' => $summary,
            'weeks' => $this->weekly($rides, $weeks),
            'power_weeks' => $powerWeeks,
            'zones' => $this->zones($rides),
            'bests' => $this->personalBests($rides),
            'plan' => $plan,
            'ftp_suggestion' => $this->ftpSuggestion($rider->ftp_watts, $summary['est_ftp'], $summary['best_20_estimated']),
            'rides' => $rides->sortByDesc('started_at')->values(),
            'consistency' => count($weeks)
                ? (int) round($rides->map(fn(Ride $r) => $r->started_at->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->toDateString())->unique()->count() / count($weeks) * 100)
                : 0,
        ];
    }

    /** One CSV row per rider (the club report table). */
    public function csvRows(Carbon $from, Carbon $to, ?int $groupId): array
    {
        $report = $this->clubReport($from, $to, $groupId);
        $rows = [[
            'Rider', 'Groups', 'Rides', 'Distance km', 'Moving hours', 'Avg speed km/h', 'Avg power W', 'Power estimated',
            'Best 20 min W', 'Estimated FTP W', 'Profile FTP W', 'Avg HR', 'Active weeks', 'Consistency %',
            'Planned sessions', 'Done', 'Plan %', 'Last ride',
        ]];

        foreach ($report['rows'] as $r) {
            $rows[] = [
                $r['rider']->full_name,
                $r['rider']->groups->pluck('name_en')->join(', '),
                $r['rides'],
                $r['distance_km'],
                round($r['moving_seconds'] / 3600, 1),
                $r['avg_speed'] ?? '',
                $r['avg_power'] ?? '',
                $r['avg_power_estimated'] ? 'yes' : 'no',
                $r['best_20'] ?? '',
                $r['est_ftp'] ?? '',
                $r['rider']->ftp_watts ?? '',
                $r['avg_hr'] ?? '',
                $r['active_weeks'],
                $r['consistency'],
                $r['plan_planned'],
                $r['plan_done'],
                $r['plan_pct'] ?? '',
                $r['last_ride_at']?->format('Y-m-d') ?? '',
            ];
        }

        return $rows;
    }

    // ---------------------------------------------------------------------------------------------------------

    /** Totals for a set of rides. Averages are weighted by moving time. */
    private function summary(Collection $rides): array
    {
        $seconds = (int) $rides->sum('moving_seconds');
        $meters = (int) $rides->sum('distance_m');
        $measured = $rides->where('power_source', '!=', 'gps_estimate')->filter(fn($r) => $r->avg_power);
        $powerRides = $measured->isNotEmpty() ? $measured : $rides->filter(fn($r) => $r->avg_power);
        $best20Measured = (int) $rides->where('power_source', '!=', 'gps_estimate')->max('best_20min_power');
        $best20Estimated = (int) $rides->where('power_source', 'gps_estimate')->max('best_20min_power');
        $best20 = $best20Measured ?: $best20Estimated;

        return [
            'rides' => $rides->count(),
            'distance_km' => round($meters / 1000, 1),
            'moving_seconds' => $seconds,
            'avg_speed' => $seconds > 0 ? round($meters / $seconds * 3.6, 1) : null,
            'avg_power' => $this->weightedAverage($powerRides, 'avg_power'),
            'avg_power_estimated' => $measured->isEmpty() && $powerRides->isNotEmpty(),
            'best_20' => $best20 ?: null,
            'best_20_estimated' => !$best20Measured && $best20Estimated > 0,
            'est_ftp' => $best20 ? (int) round($best20 * 0.95) : null,
            'avg_hr' => $this->weightedAverage($rides, 'avg_hr'),
            'max_hr' => $rides->max('max_hr') ?: null,
            'indoor' => $rides->where('is_indoor', true)->count(),
        ];
    }

    private function weightedAverage(Collection $rides, string $field): ?int
    {
        $with = $rides->filter(fn($r) => $r->{$field} && $r->moving_seconds > 0);
        $seconds = $with->sum('moving_seconds');

        return $seconds > 0 ? (int) round($with->sum(fn($r) => $r->{$field} * $r->moving_seconds) / $seconds) : null;
    }

    /** @return Carbon[] Mondays from the week of $from to the week of $to. */
    private function weekStarts(Carbon $from, Carbon $to): array
    {
        $weeks = [];
        for ($w = $from->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY); $w->lte($to); $w->addWeek()) {
            $weeks[] = $w->copy();
        }

        return $weeks;
    }

    private function weekly(Collection $rides, array $weeks): array
    {
        $grouped = $rides->groupBy(fn(Ride $r) => $r->started_at->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->toDateString());

        return array_map(function (Carbon $week) use ($grouped) {
            $inWeek = $grouped->get($week->toDateString(), collect());

            return [
                'week' => $week,
                'rides' => $inWeek->count(),
                'distance_km' => round($inWeek->sum('distance_m') / 1000, 1),
                'hours' => round($inWeek->sum('moving_seconds') / 3600, 1),
                'riders' => $inWeek->pluck('rider_id')->unique()->count(),
            ];
        }, $weeks);
    }

    /** Seconds per power zone, and the share of the total. */
    private function zones(Collection $rides): array
    {
        $seconds = array_fill(0, 6, 0);
        foreach ($rides as $ride) {
            foreach (array_slice(array_values((array) $ride->zone_seconds), 0, 6) as $i => $s) {
                $seconds[$i] += max(0, (int) $s);
            }
        }
        $total = array_sum($seconds);

        return array_map(fn($zone, $s) => [
            'zone' => $zone,
            'seconds' => $s,
            'pct' => $total ? round($s / $total * 100, 1) : 0,
        ], self::ZONES, $seconds);
    }

    private function personalBests(Collection $rides): array
    {
        $best = fn(string $field, ?callable $where = null) => ($where ? $rides->filter($where) : $rides)
            ->filter(fn($r) => $r->{$field})->sortByDesc($field)->first();

        return [
            'longest' => $best('distance_m'),
            'longest_time' => $best('moving_seconds'),
            // A fast 2 km ride is not a record: at least 20 km.
            'fastest' => $best('avg_speed_kmh', fn($r) => $r->distance_m >= 20000),
            'best_20_measured' => $best('best_20min_power', fn($r) => $r->power_source !== 'gps_estimate'),
            'best_20_estimated' => $best('best_20min_power', fn($r) => $r->power_source === 'gps_estimate'),
            'max_hr' => $best('max_hr'),
        ];
    }

    /**
     * Planned sessions per rider between $from and the end of today (future sessions are not missed yet).
     *
     * @return array<int, array<int, array{date: Carbon, workout_id: int, workout: ?\App\Models\Workout, plan: ?string}>>
     */
    private function plannedSessions(Collection $riders, Carbon $from, Carbon $to): array
    {
        $until = $to->copy()->min(now()->endOfDay());
        $riderIds = $riders->pluck('id');
        $groupIds = $riders->flatMap(fn(Rider $r) => $r->groups->pluck('id'))->unique();

        $assignments = PlanAssignment::query()
            ->where(fn($q) => $q->whereIn('rider_id', $riderIds)->orWhereIn('group_id', $groupIds))
            ->with(['plan' => fn($q) => $q->withTrashed()->with('items.workout:id,title_en,title_ar')])
            ->get();

        $result = [];
        foreach ($riders as $rider) {
            $mine = $assignments->filter(fn($a) => $a->rider_id === $rider->id || $rider->groups->contains('id', $a->group_id));
            $sessions = [];
            foreach ($mine as $assignment) {
                if (!$assignment->plan) {
                    continue;
                }
                $monday = $assignment->start_date->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
                foreach ($assignment->plan->items as $item) {
                    $date = $monday->copy()->addDays(($item->week - 1) * 7 + ($item->day - 1));
                    if ($date->betweenIncluded($from->copy()->startOfDay(), $until)) {
                        // The same workout on the same day from two plans counts once.
                        $sessions[$date->toDateString() . ':' . $item->workout_id] = [
                            'date' => $date,
                            'workout_id' => $item->workout_id,
                            'workout' => $item->workout,
                            'plan' => $assignment->plan->tr('title'),
                        ];
                    }
                }
            }
            ksort($sessions);
            $result[$rider->id] = array_values($sessions);
        }

        return $result;
    }

    /**
     * Which planned sessions were ridden: the same workout within a day of its date.
     * A session from today or yesterday that is not ridden yet is "upcoming" (the rider still has time): it is
     * listed but not counted, so the percentage only judges sessions whose window has closed.
     */
    private function adherence(array $sessions, Collection $rides): array
    {
        $done = 0;
        $counted = 0;
        $used = [];
        $windowOpen = now()->subDay()->startOfDay();
        foreach ($sessions as $i => $session) {
            $match = $rides->first(function (Ride $r) use ($session, $used) {
                return !isset($used[$r->id])
                    && (int) $r->workout_id === (int) $session['workout_id']
                    && abs($r->started_at->copy()->startOfDay()->diffInDays($session['date'], false)) <= 1;
            });
            $sessions[$i]['ride'] = $match;
            $sessions[$i]['status'] = $match ? 'done' : ($session['date']->gte($windowOpen) ? 'upcoming' : 'missed');
            if ($match) {
                $used[$match->id] = true;
                $done++;
            }
            if ($sessions[$i]['status'] !== 'upcoming') {
                $counted++;
            }
        }

        return [
            'planned' => $counted,
            'done' => $done,
            'pct' => $counted ? (int) round($done / $counted * 100) : null,
            'sessions' => $sessions,
        ];
    }

    /**
     * Suggest a new FTP when the period's estimated FTP is 5 % or more away from the profile's.
     * Not from GPS estimates: they are too rough to change training zones.
     */
    private function ftpSuggestion(?int $profileFtp, ?int $estFtp, bool $fromEstimate): ?array
    {
        if (!$estFtp || $fromEstimate) {
            return null;
        }
        if (!$profileFtp) {
            return ['direction' => 'set', 'ftp' => $estFtp];
        }
        $change = ($estFtp - $profileFtp) / $profileFtp;
        if (abs($change) < 0.05) {
            return null;
        }

        return ['direction' => $change > 0 ? 'up' : 'down', 'ftp' => $estFtp, 'pct' => (int) round($change * 100)];
    }
}
