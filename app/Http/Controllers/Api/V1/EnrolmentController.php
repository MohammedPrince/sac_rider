<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\AssignmentResource;
use App\Services\Api\EnrolmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnrolmentController extends ApiController
{
    public function __construct(protected EnrolmentService $service)
    {
    }

    /** Approved riders only (rider.approved). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer'],
            'start_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $result = $this->ensureSuccess(
            $this->service->start($this->rider($request), (int) $data['plan_id'], $data['start_date'])
        );

        return $this->data(new AssignmentResource($result['assignment']), 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->ensureSuccess($this->service->stop($this->rider($request), $id));

        return $this->data(null);
    }
}
