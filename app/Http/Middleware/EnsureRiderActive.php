<?php

namespace App\Http\Middleware;

use App\Models\Rider;
use App\Support\AppSwitch;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * After auth:sanctum. The token must belong to a rider, and a rider who was rejected or
 * suspended after signing in is stopped with a message written for them.
 */
class EnsureRiderActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $rider = $request->user();

        if (!$rider instanceof Rider) {
            throw new AuthenticationException();
        }

        // Rejected / suspended (403 account_*), or the club turned the app off for this rider (403 app_disabled_rider).
        AppSwitch::ensureRiderAllowed($rider);

        return $next($request);
    }
}
