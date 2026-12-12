<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\AnnouncementResource;
use App\Http\Resources\Api\AssignmentResource;
use App\Http\Resources\Api\RiderResource;
use App\Models\Rider;
use App\Services\Api\AnnouncementService;
use App\Services\Api\NotificationService;
use App\Services\Api\RiderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RiderController extends ApiController
{
    public function __construct(
        protected RiderService $service,
        protected AnnouncementService $announcements,
        protected NotificationService $notifications,
    ) {
    }

    /** Everything the app needs when it opens. */
    public function mainData(Request $request): JsonResponse
    {
        $rider = $this->rider($request);
        $assignment = $this->service->activeAssignment($rider);

        return $this->data([
            'rider' => (new RiderResource($rider))->resolve($request),
            'active_plan' => $assignment ? (new AssignmentResource($assignment))->resolve($request) : null,
            'announcements' => AnnouncementResource::collection($this->announcements->visible($rider, 20))->resolve($request),
            'unread_notifications' => $this->notifications->unreadCount($rider),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->data(new RiderResource($this->rider($request)));
    }

    /** DELETE rider/account {current_password}: soft-deletes the account and signs out everywhere. */
    public function deleteAccount(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => ['nullable', 'string', 'max:255']]);
        $this->ensureSuccess($this->service->deleteAccount($this->rider($request), $data['current_password'] ?? null));

        return $this->data(null);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'weight_kg' => ['sometimes', 'nullable', 'numeric', 'between:25,200'],
            'bike_type' => ['sometimes', 'required', Rule::in(Rider::BIKE_TYPES)],
            'ftp_watts' => ['sometimes', 'nullable', 'integer', 'between:50,600'],
            'threshold_hr' => ['sometimes', 'nullable', 'integer', 'between:90,220'],
            'max_hr' => ['sometimes', 'nullable', 'integer', 'between:100,230'],
            'language' => ['sometimes', 'required', Rule::in(['en', 'ar'])],
        ]);

        $result = $this->ensureSuccess($this->service->updateProfile($this->rider($request), $data));

        return $this->data(new RiderResource($result['rider']));
    }
}
