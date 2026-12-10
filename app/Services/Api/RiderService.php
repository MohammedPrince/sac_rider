<?php

namespace App\Services\Api;

use App\Models\PlanAssignment;
use App\Models\Rider;
use App\Repositories\Api\RiderRepository;

class RiderService
{
    public function __construct(protected RiderRepository $repository)
    {
    }

    public function activeAssignment(Rider $rider): ?PlanAssignment
    {
        return $this->repository->activeAssignment($rider);
    }

    public function updateProfile(Rider $rider, array $data): array
    {
        return $this->repository->updateProfile($rider, $data);
    }
}
