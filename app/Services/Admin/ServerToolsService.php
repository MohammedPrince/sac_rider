<?php

namespace App\Services\Admin;

use App\Repositories\Admin\ServerToolsRepository;

class ServerToolsService
{
    public function __construct(protected ServerToolsRepository $repository)
    {
    }

    public function overview(): array
    {
        return $this->repository->overview();
    }

    public function runCommand(string $key): array
    {
        return $this->repository->runCommand($key);
    }

    public function pushStatus(): array
    {
        return $this->repository->pushStatus();
    }

    public function testPush(int $riderId): array
    {
        return $this->repository->testPush($riderId);
    }

    public function backups(): array
    {
        return $this->repository->backups();
    }

    public function createBackup(): array
    {
        return $this->repository->createBackup();
    }

    public function backupPath(string $name): ?string
    {
        return $this->repository->backupPath($name);
    }

    public function deleteBackup(string $name): array
    {
        return $this->repository->deleteBackup($name);
    }

    public function jobs(): array
    {
        return $this->repository->jobs();
    }

    public function retryFailed(string $uuid): array
    {
        return $this->repository->retryFailed($uuid);
    }

    public function forgetFailed(string $uuid): array
    {
        return $this->repository->forgetFailed($uuid);
    }

    public function logFiles(): array
    {
        return $this->repository->logFiles();
    }

    public function readLog(?string $file, int $lines, ?string $search): array
    {
        return $this->repository->readLog($file, $lines, $search);
    }

    public function logPath(?string $file): ?string
    {
        return $this->repository->logPath($file);
    }

    public function clearLog(string $file): array
    {
        return $this->repository->clearLog($file);
    }
}
