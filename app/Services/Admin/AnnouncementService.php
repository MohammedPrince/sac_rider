<?php

namespace App\Services\Admin;

use App\Models\Announcement;
use App\Models\Group;
use App\Repositories\Admin\AnnouncementRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AnnouncementService
{
    public function __construct(protected AnnouncementRepository $repository)
    {
    }

    public function getAnnouncements(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getAnnouncements($perPage);
    }

    public function getAnnouncement(int $id): Announcement
    {
        return $this->repository->getAnnouncement($id);
    }

    public function saveAnnouncement(?int $id, array $data, bool $push = false): array
    {
        return $this->repository->saveAnnouncement($id, $data, $push);
    }

    public function pushAnnouncement(int $id): array
    {
        return $this->repository->pushAnnouncement($id);
    }

    public function deleteAnnouncement(int $id): array
    {
        return $this->repository->deleteAnnouncement($id);
    }

    public function groupOptions()
    {
        return $this->repository->groupOptions();
    }
}
