<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides every radiology route (404) while RADIOLOGY_AI_ENABLED is false.
 */
class EnsureRadiologyEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('radiology.enabled')) {
            abort(404);
        }

        return $next($request);
    }
}
