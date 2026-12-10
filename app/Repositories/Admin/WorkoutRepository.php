<?php

namespace App\Repositories\Admin;

use App\Models\Workout;
use App\Support\WorkoutSteps;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Throwable;

class WorkoutRepository
{
    public function getWorkouts(?string $type, ?string $search, int $perPage = 15): LengthAwarePaginator
    {
        return Workout::query()
            ->withCount('planItems')
            ->when($type, fn($q) => $q->where('type', $type))
            ->when($search, fn($q) => $q->where(fn($q) => $q
                ->where('title_en', 'like', "%{$search}%")
                ->orWhere('title_ar', 'like', "%{$search}%")))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getWorkout(int $id): Workout
    {
        return Workout::with('planItems.plan:id,title_en,title_ar')->findOrFail($id);
    }

    /** $data['steps'] is already normalized by WorkoutSteps. */
    public function saveWorkout(?int $id, array $data): array
    {
        try {
            $workout = $id ? Workout::findOrFail($id) : new Workout(['created_by' => Auth::guard('admin')->id()]);
            $workout->fill($data);
            $workout->total_seconds = WorkoutSteps::totalSeconds($data['steps']);
            $workout->save();

            return [
                'success' => true,
                'message' => __($id ? 'admin.workouts.updated' : 'admin.workouts.created'),
                'workout' => $workout,
            ];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    public function duplicateWorkout(int $id): array
    {
        try {
            $copy = Workout::findOrFail($id)->replicate(['created_at', 'updated_at']);
            $copy->title_en = mb_substr($copy->title_en . ' (copy)', 0, 150);
            $copy->title_ar = mb_substr($copy->title_ar . ' (نسخة)', 0, 150);
            $copy->created_by = Auth::guard('admin')->id();
            $copy->save();

            return ['success' => true, 'message' => __('admin.workouts.duplicated'), 'workout' => $copy];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    public function deleteWorkout(int $id): array
    {
        try {
            $workout = Workout::withCount('planItems')->findOrFail($id);

            // A workout inside a plan stays; remove it from the plans first.
            if ($workout->plan_items_count > 0) {
                return ['success' => false, 'message' => __('admin.workouts.in_use', ['count' => $workout->plan_items_count])];
            }

            $workout->delete();

            return ['success' => true, 'message' => __('admin.workouts.deleted')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
    }
}
