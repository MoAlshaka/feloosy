<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = ['ar', 'en'];
        $locale = $request->session()->get('locale');

        if (! $locale && $request->user()) {
            $locale = $request->user()->locale;
        }

        if (! in_array($locale, $supported, true)) {
            $locale = config('app.locale', 'ar');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
