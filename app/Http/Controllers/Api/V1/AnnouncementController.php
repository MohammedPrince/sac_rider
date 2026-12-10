<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\AnnouncementResource;
use App\Services\Api\AnnouncementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Token optional: visitors see club-wide announcements, riders also their groups'. */
class AnnouncementController extends ApiController
{
    public function __construct(protected AnnouncementService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $items = $this->service->visible($this->optionalRider($request));

        return $this->data(AnnouncementResource::collection($items)->resolve($request));
    }
}
