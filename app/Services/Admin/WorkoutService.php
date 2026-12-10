<?php

namespace App\Services\Admin;

use App\Models\Workout;
use App\Repositories\Admin\WorkoutRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class WorkoutService
{
    public function __construct(protected WorkoutRepository $repository)
    {
    }

    public function getWorkouts(?string $type, ?string $search, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getWorkouts($type, $search, $perPage);
    }

    public function getWorkout(int $id): Workout
    {
        return $this->repository->getWorkout($id);
    }

    public function saveWorkout(?int $id, array $data): array
    {
        return $this->repository->saveWorkout($id, $data);
    }

    public function duplicateWorkout(int $id): array
    {
        return $this->repository->duplicateWorkout($id);
    }

    public function deleteWorkout(int $id): array
    {
        return $this->repository->deleteWorkout($id);
    }
}
