<?php

namespace App\Services\Admin;

use App\Repositories\Admin\AppControlRepository;
use Illuminate\Support\Collection;

class AppControlService
{
    public function __construct(protected AppControlRepository $repository)
    {
    }

    public function settings(): array
    {
        return $this->repository->settings();
    }

    public function ridersWithAppOff(): Collection
    {
        return $this->repository->ridersWithAppOff();
    }

    public function update(bool $enabled, ?string $messageEn, ?string $messageAr): array
    {
        return $this->repository->update($enabled, $messageEn, $messageAr);
    }
}
