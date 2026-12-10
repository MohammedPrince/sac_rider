<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Starting plans and uploading rides: approved riders only (403 not_approved). */
class EnsureRiderApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->status !== 'approved') {
            throw ApiException::make(403, 'not_approved');
        }

        return $next($request);
    }
}
