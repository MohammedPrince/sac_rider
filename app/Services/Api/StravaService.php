<?php

namespace App\Services\Api;

use App\Models\Rider;
use App\Repositories\Api\StravaRepository;

class StravaService
{
    public function __construct(protected StravaRepository $repository)
    {
    }

    public function status(Rider $rider): array
    {
        return $this->repository->status($rider);
    }

    public function authorizeUrl(Rider $rider): string
    {
        return $this->repository->authorizeUrl($rider);
    }

    public function connect(Rider $rider, string $code, string $state, string $scope): array
    {
        return $this->repository->connect($rider, $code, $state, $scope);
    }

    public function setAutoUpload(Rider $rider, bool $autoUpload): array
    {
        return $this->repository->setAutoUpload($rider, $autoUpload);
    }

    public function disconnect(Rider $rider): void
    {
        $this->repository->disconnect($rider);
    }

    public function upload(Rider $rider, string $clientRideId): array
    {
        return $this->repository->upload($rider, $clientRideId);
    }
}
