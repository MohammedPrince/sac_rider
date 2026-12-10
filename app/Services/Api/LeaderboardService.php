<?php

namespace App\Services\Api;

use App\Models\Rider;
use App\Repositories\Api\LeaderboardRepository;

class LeaderboardService
{
    public function __construct(protected LeaderboardRepository $repository)
    {
    }

    public function thisWeek(Rider $me): array
    {
        return $this->repository->thisWeek($me);
    }
}
