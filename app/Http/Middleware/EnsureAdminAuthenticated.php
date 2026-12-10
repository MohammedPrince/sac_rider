<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');

        // Logged-out visitors go to the admin login.
        if (!$guard->check()) {
            return redirect()->route('admin.login');
        }

        // Reject disabled administrator accounts.
        if (!$guard->user()->is_active) {
            $guard->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login')
                ->withErrors(['login' => __('admin.auth.inactive')]);
        }

        return $next($request);
    }
}
