<?php

namespace App\Http\Middleware;

use App\Services\Site\VisitService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Counts a visit to a public website page (GET, successful answers only). */
class CountVisit
{
    public function __construct(protected VisitService $visits)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->isSuccessful()) {
            $this->visits->record($request);
        }

        return $response;
    }
}
