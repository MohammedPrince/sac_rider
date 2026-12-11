<?php

namespace App\Services\Admin;

use App\Models\AppRelease;
use App\Repositories\Admin\AppReleaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;

class AppReleaseService
{
    public function __construct(protected AppReleaseRepository $repository)
    {
    }

    public function releases(): Collection
    {
        return $this->repository->releases();
    }

    public function upload(UploadedFile $file, string $version, ?string $notesEn, ?string $notesAr, bool $makeCurrent, bool $requireIt, bool $force): array
    {
        return $this->repository->upload($file, $version, $notesEn, $notesAr, $makeCurrent, $requireIt, $force);
    }

    public function makeCurrent(int $id): array
    {
        return $this->repository->makeCurrent($id);
    }

    public function find(int $id): AppRelease
    {
        return $this->repository->find($id);
    }

    public function delete(int $id): array
    {
        return $this->repository->delete($id);
    }

    public function saveSettings(bool $showDownload, array $rules): array
    {
        return $this->repository->saveSettings($showDownload, $rules);
    }
}
