<?php

namespace App\Http\Resources\Api;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Plan */
class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title_en' => $this->title_en,
            'title_ar' => $this->title_ar,
            'description_en' => $this->description_en,
            'description_ar' => $this->description_ar,
            'level' => $this->level,
            'weeks' => $this->weeks,
            'rides_per_week' => $this->rides_per_week,
            'equipment' => $this->equipment,
            'visibility' => $this->visibility,
            'items' => $this->items->map(fn($item) => [
                'week' => $item->week,
                'day' => $item->day,
                'workout_id' => $item->workout_id,
            ])->values(),
            // GET /plans/{id} only.
            'workouts' => $this->when(
                $this->relationLoaded('workouts'),
                fn() => WorkoutResource::collection($this->getRelation('workouts')),
            ),
        ];
    }
}
