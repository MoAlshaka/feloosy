<?php

namespace App\Http\Middleware;

use App\Support\Dates;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The interface writes dates as dd/mm/yyyy; validation, models and the API
 * speak yyyy-mm-dd. Converting here keeps every controller and every rule
 * unchanged and covers web forms and API calls alike.
 */
class NormalizeDateInput
{
    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->all();
        $normalized = $this->walk($input);

        if ($normalized !== $input) {
            $request->merge($normalized);
        }

        return $next($request);
    }

    /**
     * @param  array<mixed>  $input
     * @return array<mixed>
     */
    private function walk(array $input): array
    {
        foreach ($input as $key => $value) {
            if (is_array($value)) {
                $input[$key] = $this->walk($value);
                continue;
            }

            $parsed = Dates::parse($value);

            if ($parsed !== null) {
                $input[$key] = $parsed;
            }
        }

        return $input;
    }
}
