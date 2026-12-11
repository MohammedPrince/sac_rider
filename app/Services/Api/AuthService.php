<?php

namespace App\Services\Api;

use App\Models\Rider;
use App\Repositories\Api\AuthRepository;

class AuthService
{
    public function __construct(protected AuthRepository $repository)
    {
    }

    public function requestCode(string $phone): array
    {
        return $this->repository->requestCode($phone);
    }

    public function verifyCode(string $phone, string $code, ?string $deviceId = null): array
    {
        return $this->repository->verifyCode($phone, $code, $deviceId);
    }

    public function login(string $email, string $password, ?string $deviceId = null): array
    {
        return $this->repository->login($email, $password, $deviceId);
    }

    public function checkSetupCode(string $email, ?string $code, ?string $phone = null): void
    {
        $this->repository->checkSetupCode($email, $code, $phone);
    }

    public function setPassword(string $email, ?string $code, string $password, ?string $deviceId = null, ?string $phone = null): array
    {
        return $this->repository->setPassword($email, $code, $password, $deviceId, $phone);
    }

    public function logout(Rider $rider, ?string $deviceToken = null): void
    {
        $this->repository->logout($rider, $deviceToken);
    }
}
