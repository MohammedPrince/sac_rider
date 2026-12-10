<?php

namespace App\Services\Admin;

use App\Models\Plan;
use App\Models\Ride;
use App\Models\Rider;
use App\Models\Workout;
use App\Repositories\Admin\DashboardRepository;
use App\Repositories\Site\VisitRepository;

class DashboardService
{
    public function __construct(protected DashboardRepository $repository, protected VisitRepository $visits)
    {
    }

    public function getDashboardData(): array
    {
        return $this->repository->getDashboardData() + ['visits' => $this->visits->dashboardCounts()];
    }
}
