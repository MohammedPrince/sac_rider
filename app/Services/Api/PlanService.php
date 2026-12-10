<?php

namespace App\Services\Api;

use App\Models\Plan;
use App\Models\Rider;
use App\Repositories\Api\PlanRepository;
use Illuminate\Database\Eloquent\Collection;

class PlanService
{
    public function __construct(protected PlanRepository $repository)
    {
    }

    public function visiblePlans(?Rider $rider): Collection
    {
        return $this->repository->visiblePlans($rider);
    }

    public function visiblePlan(int $id, ?Rider $rider): Plan
    {
        return $this->repository->visiblePlan($id, $rider);
    }
}
