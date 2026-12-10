<?php

namespace App\Http\Resources\Api;

use App\Models\Workout;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Workout */
class WorkoutResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title_en' => $this->title_en,
            'title_ar' => $this->title_ar,
            'type' => $this->type,
            'visibility' => $this->visibility,
            'description_en' => $this->description_en,
            'description_ar' => $this->description_ar,
            'total_seconds' => $this->total_seconds,
            // tbl_workouts.steps unchanged (App\Support\WorkoutSteps format).
            'steps' => $this->steps ?? [],
        ];
    }
}
