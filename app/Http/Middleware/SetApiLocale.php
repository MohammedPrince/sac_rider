<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** Rider API: messages in the language of Accept-Language (en | ar, also "ar-SD", "en-US,en;q=0.9"). */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $preferred = $request->getPreferredLanguage(['en', 'ar']);
        App::setLocale($request->headers->has('Accept-Language') && $preferred ? $preferred : config('app.locale', 'en'));

        return $next($request);
    }
}
