<?php

namespace App\Http\Resources\Api;

use App\Models\PlanAssignment;
use App\Support\ApiDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PlanAssignment */
class AssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'assignment_id' => $this->id,
            'plan_id' => $this->plan_id,
            'start_date' => ApiDate::date($this->start_date),
            // self: the rider started it in the app; assigned: a coach gave it (to the rider or a group).
            'source' => $this->isSelfStarted() ? 'self' : 'assigned',
        ];
    }
}
