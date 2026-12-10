<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\CountVisit;
use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureAppEnabled;
use App\Http\Middleware\EnsureRiderActive;
use App\Http\Middleware\EnsureRiderApproved;
use App\Http\Middleware\SetApiLocale;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register authentication middleware aliases.
        $middleware->alias([
            'admin.auth' => EnsureAdminAuthenticated::class,
            'admin.role' => EnsureAdminRole::class,
            'rider.active' => EnsureRiderActive::class,
            'rider.approved' => EnsureRiderApproved::class,
            'count.visit' => CountVisit::class,
        ]);

        // A signed-in admin opening the login page goes to the dashboard.
        $middleware->redirectUsersTo(fn() => route('admin.dashboard'));
        // The rider API answers 401 JSON instead of redirecting to a login page.
        $middleware->redirectGuestsTo(fn(Request $request) => $request->is('api/*') ? null : route('admin.login'));

        // English / Arabic for every web page (?lang=en|ar, remembered in a cookie).
        $middleware->web(append: [
            SetLocale::class,
        ]);

        // The rider app: language from Accept-Language.
        $middleware->api(prepend: [
            SetApiLocale::class,
        ]);
        // The club can turn the app off for everyone (503 app_disabled; GET /app/status still answers).
        $middleware->api(append: [
            EnsureAppEnabled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Rider API errors: {"message", "reason", "errors"} in the request's language.
        $exceptions->render(function (Throwable $e, Request $request) {
            return $request->is('api/*') ? ApiExceptionRenderer::render($e, $request) : null;
        });
    })->create();
