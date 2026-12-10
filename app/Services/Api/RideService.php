<?php

namespace App\Services\Api;

use App\Models\Rider;
use App\Repositories\Api\RideRepository;

class RideService
{
    public function __construct(protected RideRepository $repository)
    {
    }

    public function store(Rider $rider, array $data): array
    {
        return $this->repository->store($rider, $data);
    }
}
