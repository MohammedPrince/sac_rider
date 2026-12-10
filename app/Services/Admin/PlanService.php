<?php

namespace App\Services\Admin;

use App\Models\Group;
use App\Models\Plan;
use App\Models\PlanAssignment;
use App\Models\Rider;
use App\Models\Workout;
use App\Repositories\Admin\PlanRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PlanService
{
    public function __construct(protected PlanRepository $repository)
    {
    }

    public function getPlans(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getPlans($perPage);
    }

    public function getPlan(int $id): Plan
    {
        return $this->repository->getPlan($id);
    }

    public function savePlan(?int $id, array $data, array $grid): array
    {
        return $this->repository->savePlan($id, $data, $grid);
    }

    public function assignPlan(int $planId, array $data): array
    {
        return $this->repository->assignPlan($planId, $data);
    }

    public function removeAssignment(int $planId, int $assignmentId): array
    {
        return $this->repository->removeAssignment($planId, $assignmentId);
    }

    public function deletePlan(int $id): array
    {
        return $this->repository->deletePlan($id);
    }

    public function workoutOptions()
    {
        return $this->repository->workoutOptions();
    }

    public function riderOptions()
    {
        return $this->repository->riderOptions();
    }

    public function groupOptions()
    {
        return $this->repository->groupOptions();
    }
}
