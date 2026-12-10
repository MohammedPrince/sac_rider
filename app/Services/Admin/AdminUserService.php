<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Repositories\Admin\AdminUserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminUserService
{
    public function __construct(protected AdminUserRepository $repository)
    {
    }

    public function getAdmins(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getAdmins($perPage);
    }

    public function getAdmin(int $id): Admin
    {
        return $this->repository->getAdmin($id);
    }

    public function saveAdmin(?int $id, array $data, int $currentAdminId): array
    {
        return $this->repository->saveAdmin($id, $data, $currentAdminId);
    }

    public function deleteAdmin(int $id, int $currentAdminId): array
    {
        return $this->repository->deleteAdmin($id, $currentAdminId);
    }

    public function getLogs(?string $category, ?string $search, int $perPage = 25): LengthAwarePaginator
    {
        return $this->repository->getLogs($category, $search, $perPage);
    }
}
