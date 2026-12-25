<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locale::normalize(
            $request->user()?->locale
                ?? $request->session()->get('locale')
                ?? config('app.locale')
        );

        app()->setLocale($locale);
        $request->session()->put('locale', $locale);

        return $next($request);
    }
}
