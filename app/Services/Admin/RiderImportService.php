<?php

namespace App\Services\Admin;

use App\Repositories\Admin\RiderImportRepository;

class RiderImportService
{
    public function __construct(protected RiderImportRepository $repository)
    {
    }

    public function import(string $path, bool $save): array
    {
        return $this->repository->import($path, $save);
    }
}
