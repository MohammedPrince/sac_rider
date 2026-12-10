<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits a route to some admin roles: ->middleware('admin.role:super_admin,coach').
 * Viewers can open every page but change nothing.
 */
class EnsureAdminRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $admin = Auth::guard('admin')->user();

        if (!$admin || !in_array($admin->role, $roles, true)) {
            abort(403, __('admin.auth.no_permission'));
        }

        return $next($request);
    }
}
