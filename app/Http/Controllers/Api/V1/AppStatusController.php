<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Rider;
use App\Support\AppReleases;
use App\Support\AppSwitch;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AppStatusController extends ApiController
{
    /**
     * GET /app/status (token optional). Answers even while the app is off, so the app can show the club's
     * message and find out when it is back on. With a token, also says whether the app is off for this rider.
     */
    public function show(): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();

        // "update": the club's update rules per platform (RIDER_API.md 4.12); the app compares its own version.
        return $this->data(AppSwitch::statusFor($user instanceof Rider ? $user : null) + ['update' => AppReleases::forApi()]);
    }
}
