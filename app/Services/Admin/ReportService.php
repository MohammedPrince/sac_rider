<?php

namespace App\Services\Admin;

use App\Repositories\Admin\ReportRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(protected ReportRepository $repository)
    {
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function period(?string $from, ?string $to): array
    {
        return $this->repository->period($from, $to);
    }

    public function groupOptions(): Collection
    {
        return $this->repository->groupOptions();
    }

    public function clubReport(Carbon $from, Carbon $to, ?int $groupId): array
    {
        return $this->repository->clubReport($from, $to, $groupId);
    }

    public function riderReport(int $riderId, Carbon $from, Carbon $to): array
    {
        return $this->repository->riderReport($riderId, $from, $to);
    }

    public function csvRows(Carbon $from, Carbon $to, ?int $groupId): array
    {
        return $this->repository->csvRows($from, $to, $groupId);
    }
}
