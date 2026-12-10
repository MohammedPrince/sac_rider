<?php

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Group;
use App\Models\Rider;
use App\Repositories\Admin\GroupRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GroupService
{
    public function __construct(protected GroupRepository $repository)
    {
    }

    public function getGroups(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getGroups($perPage);
    }

    public function getGroup(int $id): Group
    {
        return $this->repository->getGroup($id);
    }

    public function saveGroup(?int $id, array $data): array
    {
        return $this->repository->saveGroup($id, $data);
    }

    public function deleteGroup(int $id): array
    {
        return $this->repository->deleteGroup($id);
    }

    public function coachOptions()
    {
        return $this->repository->coachOptions();
    }

    public function riderOptions()
    {
        return $this->repository->riderOptions();
    }
}
