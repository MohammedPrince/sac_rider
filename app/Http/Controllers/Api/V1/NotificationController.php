<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\NotificationResource;
use App\Models\RiderDevice;
use App\Services\Api\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RIDER_API.md 4.9: push devices and the notification inbox. Pending riders get them too. */
class NotificationController extends ApiController
{
    public function __construct(protected NotificationService $service)
    {
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'min:20', 'max:4096'],
            'platform' => ['required', Rule::in(RiderDevice::PLATFORMS)],
            'device_name' => ['nullable', 'string', 'max:100'],
            'lang' => ['nullable', Rule::in(['en', 'ar'])],
        ]);

        $this->ensureSuccess($this->service->registerDevice($this->rider($request), $data));

        return $this->data(null);
    }

    public function removeDevice(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:4096']]);
        $this->service->removeDevice($this->rider($request), $data['token']);

        return $this->data(null);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $rider = $this->rider($request);
        $page = $this->service->inbox($rider, $request->integer('page', 1));

        return $this->data([
            'items' => NotificationResource::collection($page->getCollection())->resolve($request),
            'unread_count' => $this->service->unreadCount($rider),
            'page' => $page->currentPage(),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return $this->data(new NotificationResource($this->service->item($this->rider($request), $id)));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->data(['unread_count' => $this->service->unreadCount($this->rider($request))]);
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $rider = $this->rider($request);
        $this->service->markRead($rider, $id);

        return $this->data(['unread_count' => $this->service->unreadCount($rider)]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $this->service->markAllRead($this->rider($request));

        return $this->data(['unread_count' => 0]);
    }
}
