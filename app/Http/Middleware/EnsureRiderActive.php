<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\Rider;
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

        if ($rider->isBlocked()) {
            throw ApiException::make(403, 'account_' . $rider->status);
        }

        return $next($request);
    }
}
