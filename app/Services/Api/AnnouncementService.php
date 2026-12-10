<?php

namespace App\Services\Api;

use App\Models\Rider;
use App\Repositories\Api\AnnouncementRepository;
use Illuminate\Database\Eloquent\Collection;

class AnnouncementService
{
    public function __construct(protected AnnouncementRepository $repository)
    {
    }

    public function visible(?Rider $rider, int $limit = 50): Collection
    {
        return $this->repository->visible($rider, $limit);
    }
}
