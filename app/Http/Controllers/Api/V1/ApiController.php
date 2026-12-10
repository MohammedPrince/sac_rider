<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Rider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

abstract class ApiController extends Controller
{
    /** Every 2xx answer is a JSON object with "data" (also when there is nothing: {"data": null}). */
    protected function data(mixed $data, int $status = 200): JsonResponse
    {
        if ($data instanceof \Illuminate\Http\Resources\Json\JsonResource) {
            $data = $data->resolve(request());
        }

        // JSON_PRESERVE_ZERO_FRACTION: 72.0 stays 72.0, so Dart reads a double, not an int.
        return response()->json(['data' => $data], $status, [], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }

    /** A repository result that failed unexpectedly (already reported) -> 500. */
    protected function ensureSuccess(array $result): array
    {
        if (!($result['success'] ?? false)) {
            throw ApiException::make(500, 'server_error');
        }

        return $result;
    }

    /** Routes where the token is optional: the signed-in rider, or null for a visitor (or a blocked account). */
    protected function optionalRider(Request $request): ?Rider
    {
        $user = Auth::guard('sanctum')->user();

        return $user instanceof Rider && !$user->isBlocked() ? $user : null;
    }

    protected function rider(Request $request): Rider
    {
        return $request->user();
    }
}
