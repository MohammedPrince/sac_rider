<?php

namespace App\Repositories\Admin;

use App\Models\Plan;
use App\Models\Ride;
use App\Models\Rider;
use App\Models\Workout;

class DashboardRepository
{
    public function getDashboardData(): array
    {
        $weekStart = now()->startOfWeek(\Carbon\CarbonInterface::MONDAY);

        $ridesThisWeek = Ride::query()->where('started_at', '>=', $weekStart);

        return [
            'counts' => [
                'approved' => Rider::where('status', 'approved')->count(),
                'pending' => Rider::where('status', 'pending')->count(),
                'workouts' => Workout::where('is_active', true)->count(),
                'plans' => Plan::where('is_active', true)->count(),
                'rides_week' => (clone $ridesThisWeek)->count(),
                'km_week' => round((clone $ridesThisWeek)->sum('distance_m') / 1000, 1),
                'active_riders_week' => (clone $ridesThisWeek)->distinct('rider_id')->count('rider_id'),
            ],
            'pendingRiders' => Rider::where('status', 'pending')->latest()->limit(6)->get(),
            'latestRides' => Ride::with(['rider:id,full_name', 'workout:id,title_en,title_ar'])
                ->latest('started_at')->limit(8)->get(),
        ];
    }
}
