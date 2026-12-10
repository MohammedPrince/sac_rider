<?php

namespace App\Http\Middleware;

use App\Support\AppSwitch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Every rider API request: 503 app_disabled while the club has turned the app off (GET /app/status still answers). */
class EnsureAppEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->is('api/v1/app/status')) {
            AppSwitch::ensureOn();
        }

        return $next($request);
    }
}
