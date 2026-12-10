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

    public function verifyCode(string $phone, string $code): array
    {
        return $this->repository->verifyCode($phone, $code);
    }

    public function login(string $email, string $password): array
    {
        return $this->repository->login($email, $password);
    }

    public function checkSetupCode(string $email, string $code): void
    {
        $this->repository->checkSetupCode($email, $code);
    }

    public function setPassword(string $email, string $code, string $password): array
    {
        return $this->repository->setPassword($email, $code, $password);
    }

    public function logout(Rider $rider, ?string $deviceToken = null): void
    {
        $this->repository->logout($rider, $deviceToken);
    }
}
