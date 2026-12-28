<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventBackHistory
{
    /**
     * Prevent browsers and bfcache from storing authenticated or protected pages.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $wasAuthenticated = $request->user() !== null;

        $response = $next($request);

        if ($request->is('storage/*')) {
            return $response;
        }

        if ($wasAuthenticated || $request->user() !== null || self::isProtectedRoute($request)) {
            self::applyNoCacheHeaders($response);
        }

        return $response;
    }

    public static function isProtectedRoute(Request $request): bool
    {
        $routeMiddlewares = $request->route()?->gatherMiddleware() ?? [];

        foreach ($routeMiddlewares as $middleware) {
            if ($middleware === 'auth' || str_starts_with((string) $middleware, 'Illuminate\Auth\Middleware\Authenticate')) {
                return true;
            }
        }

        return false;
    }

    public static function applyNoCacheHeaders(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
