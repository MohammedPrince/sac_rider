<?php

namespace App\Services\Admin;

use App\Models\Notification;
use App\Repositories\Admin\NotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class NotificationService
{
    public function __construct(protected NotificationRepository $repository)
    {
    }

    public function getNotifications(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getNotifications($perPage);
    }

    public function getNotification(int $id): Notification
    {
        return $this->repository->getNotification($id);
    }

    public function getRecipients(Notification $notification): LengthAwarePaginator
    {
        return $this->repository->getRecipients($notification);
    }

    public function audienceLabel(Notification $notification): string
    {
        return $this->repository->audienceLabel($notification);
    }

    public function groupOptions(): Collection
    {
        return $this->repository->groupOptions();
    }

    public function riderOptions(): Collection
    {
        return $this->repository->riderOptions();
    }

    public function send(array $data): array
    {
        return $this->repository->send($data);
    }

    public function resendPush(int $id): array
    {
        return $this->repository->resendPush($id);
    }

    public function deleteNotification(int $id): array
    {
        return $this->repository->deleteNotification($id);
    }
}
