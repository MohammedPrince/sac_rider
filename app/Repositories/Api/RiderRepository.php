<?php

namespace App\Repositories\Api;

use App\Models\PlanAssignment;
use App\Models\Rider;
use Throwable;

class RiderRepository
{
    /** The rider's latest assignment: their own or one of their groups'. */
    public function activeAssignment(Rider $rider): ?PlanAssignment
    {
        $groupIds = $rider->groupIds();

        return PlanAssignment::query()
            ->whereHas('plan')
            ->where(fn($q) => $q->where('rider_id', $rider->id)->orWhereIn('group_id', $groupIds))
            ->latest('id')
            ->first();
    }

    /** Training profile only; full_name and phone are changed by an admin. null clears a value. */
    public function updateProfile(Rider $rider, array $data): array
    {
        try {
            $rider->forceFill($data)->save();

            return ['success' => true, 'rider' => $rider->refresh()];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }
    }
}
