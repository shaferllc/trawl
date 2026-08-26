<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds RFC 8594 Sunset / Deprecation headers to responses for any route listed
 * in config('trawl.deprecations'), giving integrators advance, machine-readable
 * notice before an endpoint is removed.
 */
class ApplyDeprecationHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $routeName = $request->route()?->getName();
        $sunset = $routeName ? (config('trawl.deprecations')[$routeName] ?? null) : null;

        if ($sunset !== null) {
            $date = Carbon::parse($sunset);
            $response->headers->set('Deprecation', 'true');
            $response->headers->set('Sunset', $date->toRfc7231String());
            $response->headers->set('Link', '<'.route('reference').'>; rel="deprecation"');
        }

        return $response;
    }
}
