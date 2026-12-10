<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        $admin = Auth::guard('admin')->user();

        if ($admin && $admin->is_active) {
            return redirect()->route('admin.dashboard');
        }

        if ($admin) {
            Auth::guard('admin')->logout();
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $credentials['is_active'] = true;

        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $admin = Auth::guard('admin')->user();
            $admin->forceFill(['last_login_at' => now()])->save();

            ActivityLogger::log('login', 'Signed in to the admin panel', $admin, [], ActivityLogger::actorFor($admin), 'auth');

            return redirect()->intended(route('admin.dashboard'));
        }

        ActivityLogger::log('login_failed', "Failed admin sign-in for \"{$credentials['username']}\"", null, [
            'username' => $credentials['username'],
        ], ActivityLogger::guest($credentials['username']), 'auth');

        return back()
            ->withErrors(['login' => __('admin.auth.failed')])
            ->onlyInput('username');
    }

    public function logout(Request $request)
    {
        if ($admin = Auth::guard('admin')->user()) {
            ActivityLogger::log('logout', 'Signed out of the admin panel', $admin, [], ActivityLogger::actorFor($admin), 'auth');
        }

        Auth::guard('admin')->logout();

        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
