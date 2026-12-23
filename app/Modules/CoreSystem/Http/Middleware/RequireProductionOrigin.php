<?php

namespace App\Modules\CoreSystem\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireProductionOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isProduction()) {
            return $next($request);
        }

        // The web server handles HTTP redirects before any credentials reach Laravel.
        $origin = rtrim((string) config('app.url'), '/');
        if (! $request->isSecure() || strcasecmp($request->getSchemeAndHttpHost(), $origin) !== 0) {
            return response('Gunakan alamat HTTPS resmi pondok.', 403);
        }

        return $next($request);
    }
}
