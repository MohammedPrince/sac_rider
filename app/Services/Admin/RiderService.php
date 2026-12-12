<?php

namespace App\Services\Admin;

use App\Models\Group;
use App\Models\Rider;
use App\Repositories\Admin\RiderRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

class RiderService
{
    public function __construct(protected RiderRepository $repository)
    {
    }

    public function getRiders(?string $status, ?string $search, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getRiders($status, $search, $perPage);
    }

    public function statusCounts(): array
    {
        return $this->repository->statusCounts();
    }

    public function getRider(int $id): Rider
    {
        return $this->repository->getRider($id);
    }

    public function createRider(array $data, UploadedFile $photo): array
    {
        return $this->repository->createRider($data, $photo);
    }

    public function updateRider(int $id, array $data): array
    {
        return $this->repository->updateRider($id, $data);
    }

    public function changeStatus(int $id, string $action, ?string $note): array
    {
        return $this->repository->changeStatus($id, $action, $note);
    }

    public function setAppAccess(int $id, bool $enabled): array
    {
        return $this->repository->setAppAccess($id, $enabled);
    }

    public function changePassword(int $id, string $password): array
    {
        return $this->repository->changePassword($id, $password);
    }

    public function resetPassword(int $id): array
    {
        return $this->repository->resetPassword($id);
    }

    public function deleteRiders(array $ids): array
    {
        return $this->repository->deleteRiders($ids);
    }

    public function deleteRider(int $id): array
    {
        return $this->repository->deleteRider($id);
    }

    public function groupOptions()
    {
        return $this->repository->groupOptions();
    }
}
