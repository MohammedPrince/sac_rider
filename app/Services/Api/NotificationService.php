<?php

namespace App\Services\Api;

use App\Models\Rider;
use App\Models\RiderNotification;
use App\Repositories\Api\NotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationService
{
    public function __construct(protected NotificationRepository $repository)
    {
    }

    public function registerDevice(Rider $rider, array $data): array
    {
        return $this->repository->registerDevice($rider, $data);
    }

    public function removeDevice(Rider $rider, string $token): void
    {
        $this->repository->removeDevice($rider, $token);
    }

    public function inbox(Rider $rider, int $page): LengthAwarePaginator
    {
        return $this->repository->inbox($rider, $page);
    }

    public function item(Rider $rider, int $notificationId): RiderNotification
    {
        return $this->repository->item($rider, $notificationId);
    }

    public function unreadCount(Rider $rider): int
    {
        return $this->repository->unreadCount($rider);
    }

    public function markRead(Rider $rider, int $notificationId): void
    {
        $this->repository->markRead($rider, $notificationId);
    }

    public function markAllRead(Rider $rider): void
    {
        $this->repository->markAllRead($rider);
    }
}
