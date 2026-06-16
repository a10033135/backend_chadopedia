<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminApiKey
{
    /**
     * Require a shared secret for write requests to the content API.
     *
     * Read endpoints (index/show) stay public for the Astro frontend; only
     * store/update/destroy go through this check until proper admin-token
     * auth (e.g. Sanctum) is added.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('app.admin_api_key');

        if (blank($expected) || ! hash_equals($expected, (string) $request->header('X-Admin-Api-Key'))) {
            abort(401, 'Unauthorized.');
        }

        return $next($request);
    }
}
