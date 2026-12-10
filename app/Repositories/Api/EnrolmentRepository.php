<?php

namespace App\Repositories\Api;

use App\Exceptions\ApiException;
use App\Models\PlanAssignment;
use App\Models\Rider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Riders starting and stopping plans themselves. One self-started plan at a time; coach assignments stay. */
class EnrolmentRepository
{
    public function __construct(protected PlanRepository $plans)
    {
    }

    public function start(Rider $rider, int $planId, string $startDate): array
    {
        $plan = $this->plans->findVisible($planId, $rider);
        // The app sends a Monday; keep the calendar aligned if it ever does not.
        $monday = Carbon::parse($startDate)->startOfWeek(Carbon::MONDAY)->toDateString();

        try {
            $assignment = DB::transaction(function () use ($rider, $plan, $monday) {
                PlanAssignment::where('rider_id', $rider->id)->whereNull('assigned_by')->get()
                    ->each(fn(PlanAssignment $old) => $old->delete());

                return PlanAssignment::create([
                    'plan_id' => $plan->id,
                    'rider_id' => $rider->id,
                    'group_id' => null,
                    'start_date' => $monday,
                    'assigned_by' => null,
                ]);
            });

            return ['success' => true, 'assignment' => $assignment];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }
    }

    public function stop(Rider $rider, int $assignmentId): array
    {
        $assignment = PlanAssignment::find($assignmentId);
        $groupIds = $rider->groupIds();

        $mine = $assignment && (
            (int) $assignment->rider_id === (int) $rider->id
            || ($assignment->group_id !== null && in_array((int) $assignment->group_id, array_map('intval', $groupIds), true))
        );
        if (!$mine) {
            throw ApiException::make(404, 'not_found');
        }
        if (!$assignment->isSelfStarted()) {
            throw ApiException::make(403, 'assigned_by_coach');
        }

        try {
            $assignment->delete();

            return ['success' => true];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }
    }
}
