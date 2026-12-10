<?php

namespace App\Services\Site;

use App\Repositories\Site\VisitRepository;
use Illuminate\Http\Request;

class VisitService
{
    public function __construct(protected VisitRepository $repository)
    {
    }

    public function record(Request $request): void
    {
        $this->repository->record($request);
    }

    public function publicCounts(): array
    {
        return $this->repository->publicCounts();
    }

    public function dashboardCounts(): array
    {
        return $this->repository->dashboardCounts();
    }
}
