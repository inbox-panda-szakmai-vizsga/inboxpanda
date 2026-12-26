<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InternalAPIAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = config('services.internal_api.key');

        if (! is_string($key) || $key === '') {
            abort(500, 'Internal API key is not configured.');
        }

        $header = $request->header('X-API-KEY');

        if (! is_string($header) || $header === '') {
            return response("Missing 'X-API-KEY' header!", 401);
        }

        if (! hash_equals(hash('sha256', $key), hash('sha256', $header))) {
            return response('Invalid API key.', 403);
        }

        return $next($request);
    }
}
