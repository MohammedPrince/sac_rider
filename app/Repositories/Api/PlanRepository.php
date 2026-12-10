<?php

namespace App\Repositories\Api;

use App\Exceptions\ApiException;
use App\Models\Plan;
use App\Models\Rider;
use App\Models\Workout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Plans a rider (or a visitor) may see:
 *   visitor: public; rider: public + members + assigned plans given to them or their groups.
 * Only active plans, and only calendar items whose workout still exists.
 */
class PlanRepository
{
    public function visiblePlans(?Rider $rider): Collection
    {
        return $this->visibleQuery($rider)
            ->with(['items' => fn($q) => $q->whereHas('workout')])
            ->orderBy('id')
            ->get();
    }

    /** The plan with its calendar and every workout it uses; 404 when not visible. */
    public function visiblePlan(int $id, ?Rider $rider): Plan
    {
        $plan = $this->findVisible($id, $rider);
        $plan->load(['items' => fn($q) => $q->whereHas('workout')]);

        $plan->setRelation(
            'workouts',
            Workout::whereIn('id', $plan->items->pluck('workout_id')->unique())->orderBy('id')->get(),
        );

        return $plan;
    }

    public function findVisible(int $id, ?Rider $rider): Plan
    {
        return $this->visibleQuery($rider)->find($id) ?? throw ApiException::make(404, 'not_found');
    }

    public function visibleQuery(?Rider $rider): Builder
    {
        $query = Plan::query()->where('is_active', true);

        if (!$rider) {
            return $query->where('visibility', 'public');
        }

        $groupIds = $rider->groupIds();

        return $query->where(function (Builder $q) use ($rider, $groupIds) {
            $q->whereIn('visibility', ['public', 'members'])
                ->orWhere(function (Builder $q) use ($rider, $groupIds) {
                    $q->where('visibility', 'assigned')
                        ->whereHas('assignments', fn(Builder $a) => $a->where(
                            fn(Builder $a) => $a->where('rider_id', $rider->id)->orWhereIn('group_id', $groupIds)
                        ));
                });
        });
    }
}
