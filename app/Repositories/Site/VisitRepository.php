<?php

namespace App\Repositories\Site;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Website visitor counter. A visitor is a one-way hash of IP + browser + the day + the app key: the raw
 * IP is never stored, and the same person gets a new hash every day. Bots and admins are not counted.
 */
class VisitRepository
{
    private const TABLE = 'tbl_site_visits';
    private const BOT = '/bot|crawl|spider|slurp|preview|monitor|curl|wget|python|headless|lighthouse/i';

    public function record(Request $request): void
    {
        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::BOT, $agent) || auth('admin')->check()) {
            return;
        }

        $today = now()->toDateString();
        $hash = hash_hmac('sha256', $request->ip() . '|' . $agent . '|' . $today, (string) config('app.key'));

        try {
            DB::table(self::TABLE)->upsert(
                [['visited_on' => $today, 'visitor_hash' => $hash, 'hits' => 1, 'created_at' => now(), 'updated_at' => now()]],
                ['visited_on', 'visitor_hash'],
                ['hits' => DB::raw('hits + 1'), 'updated_at' => now()],
            );
            Cache::forget('site_visits:public');
        } catch (Throwable $e) {
            report($e); // the page still opens
        }
    }

    /** @return array{today: int, total: int} Visitors today, all visits ever (page views). Cached 1 minute. */
    public function publicCounts(): array
    {
        try {
            return Cache::remember('site_visits:public', 60, fn() => [
                'today' => DB::table(self::TABLE)->where('visited_on', now()->toDateString())->count(),
                'total' => (int) DB::table(self::TABLE)->sum('hits'),
            ]);
        } catch (Throwable $e) {
            report($e); // the landing page still opens, with zeros

            return ['today' => 0, 'total' => 0];
        }
    }

    /** @return array{today: int, week: int, month: int, total_visitors: int, total_visits: int, days: array} */
    public function dashboardCounts(): array
    {
        $since = now()->subDays(13)->toDateString();
        $perDay = DB::table(self::TABLE)
            ->where('visited_on', '>=', $since)
            ->selectRaw('visited_on, COUNT(*) as visitors')
            ->groupBy('visited_on')
            ->pluck('visitors', 'visited_on');

        $days = [];
        for ($d = 13; $d >= 0; $d--) {
            $date = now()->subDays($d)->toDateString();
            $days[] = ['date' => $date, 'visitors' => (int) ($perDay[$date] ?? 0)];
        }

        return [
            'today' => (int) ($perDay[now()->toDateString()] ?? 0),
            'week' => DB::table(self::TABLE)->where('visited_on', '>=', now()->subDays(6)->toDateString())->count(),
            'month' => DB::table(self::TABLE)->where('visited_on', '>=', now()->subDays(29)->toDateString())->count(),
            'total_visitors' => DB::table(self::TABLE)->count(),
            'total_visits' => (int) DB::table(self::TABLE)->sum('hits'),
            'days' => $days,
        ];
    }
}
