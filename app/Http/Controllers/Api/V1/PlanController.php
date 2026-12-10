<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\PlanResource;
use App\Services\Api\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Token optional: visitors see public plans, riders also members-only and assigned ones. */
class PlanController extends ApiController
{
    public function __construct(protected PlanService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $plans = $this->service->visiblePlans($this->optionalRider($request));

        return $this->data(PlanResource::collection($plans)->resolve($request));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return $this->data(new PlanResource($this->service->visiblePlan($id, $this->optionalRider($request))));
    }
}
