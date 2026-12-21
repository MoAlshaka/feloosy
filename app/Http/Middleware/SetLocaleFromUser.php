<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * The API answers in the language the user chose. Without this every label
 * (categories, budgets, report slices) comes back in the app default, which is
 * how the mobile app ended up showing "Food" inside an Arabic screen.
 */
class SetLocaleFromUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $locale = $request->header('X-Locale') ?: $user?->locale;

        if (in_array($locale, ['ar', 'en'], true)) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
        }

        return $next($request);
    }
}
