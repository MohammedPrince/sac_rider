<?php

namespace App\Repositories\Admin;

use App\Models\Group;
use App\Models\Plan;
use App\Models\PlanAssignment;
use App\Models\Rider;
use App\Models\Workout;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class PlanRepository
{
    public function getPlans(int $perPage = 15): LengthAwarePaginator
    {
        return Plan::withCount(['items', 'assignments'])->latest()->paginate($perPage);
    }

    public function getPlan(int $id): Plan
    {
        return Plan::with([
            'items.workout:id,title_en,title_ar,type,total_seconds',
            'assignments' => fn($q) => $q->with(['rider:id,full_name', 'group:id,name_en,name_ar', 'assigner:id,name'])->latest(),
        ])->findOrFail($id);
    }

    /** $grid = [week => [day => workout_id|null]] */
    public function savePlan(?int $id, array $data, array $grid): array
    {
        try {
            $plan = DB::transaction(function () use ($id, $data, $grid) {
                $plan = $id ? Plan::findOrFail($id) : new Plan(['created_by' => Auth::guard('admin')->id()]);
                $plan->fill($data);
                $plan->save();

                $now = now();
                $rows = [];
                foreach ($grid as $week => $days) {
                    if ($week < 1 || $week > $plan->weeks) {
                        continue;
                    }
                    foreach ((array) $days as $day => $workoutId) {
                        if ($workoutId && $day >= 1 && $day <= 7) {
                            $rows[] = [
                                'plan_id' => $plan->id,
                                'week' => (int) $week,
                                'day' => (int) $day,
                                'workout_id' => (int) $workoutId,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }

                $plan->items()->delete();
                if ($rows) {
                    $plan->items()->insert($rows);
                }

                return $plan;
            });

            return [
                'success' => true,
                'message' => __($id ? 'admin.plans.updated' : 'admin.plans.created'),
                'plan' => $plan,
            ];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    public function assignPlan(int $planId, array $data): array
    {
        try {
            $plan = Plan::findOrFail($planId);

            PlanAssignment::create([
                'plan_id' => $plan->id,
                'rider_id' => $data['target_type'] === 'rider' ? $data['rider_id'] : null,
                'group_id' => $data['target_type'] === 'group' ? $data['group_id'] : null,
                'start_date' => $data['start_date'],
                'assigned_by' => Auth::guard('admin')->id(),
            ]);

            return ['success' => true, 'message' => __('admin.plans.assigned')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    public function removeAssignment(int $planId, int $assignmentId): array
    {
        try {
            PlanAssignment::where('plan_id', $planId)->findOrFail($assignmentId)->delete();

            return ['success' => true, 'message' => __('admin.plans.unassigned')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
    }

    public function deletePlan(int $id): array
    {
        try {
            Plan::findOrFail($id)->delete();

            return ['success' => true, 'message' => __('admin.plans.deleted')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
    }

    public function workoutOptions()
    {
        return Workout::where('is_active', true)->orderBy('type')->orderBy('title_en')
            ->get(['id', 'title_en', 'title_ar', 'type', 'total_seconds']);
    }

    public function riderOptions()
    {
        return Rider::where('status', 'approved')->orderBy('full_name')->get(['id', 'full_name']);
    }

    public function groupOptions()
    {
        return Group::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
    }
}
