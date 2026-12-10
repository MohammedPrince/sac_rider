<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /**
     * Turns a repository result (['success' => bool, 'message' => string]) into a redirect
     * with a flash message: success → $route, failure → back with the input.
     */
    protected function redirectWith(array $result, string $route, array $params = []): RedirectResponse
    {
        if ($result['success'] ?? false) {
            return redirect()->route($route, $params)->with('success', $result['message']);
        }

        return back()->withInput()->with('error', $result['message'] ?? __('admin.common.save_failed'));
    }
}
