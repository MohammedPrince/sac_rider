<?php

namespace App\Services\Api;

use App\Models\Rider;
use App\Repositories\Api\EnrolmentRepository;

class EnrolmentService
{
    public function __construct(protected EnrolmentRepository $repository)
    {
    }

    public function start(Rider $rider, int $planId, string $startDate): array
    {
        return $this->repository->start($rider, $planId, $startDate);
    }

    public function stop(Rider $rider, int $assignmentId): array
    {
        return $this->repository->stop($rider, $assignmentId);
    }
}
