<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In production, send visitors on another host or on plain http (www.trilink.lk, http://trilink.lk)
 * to the APP_URL address with a permanent redirect, so search engines see one site, not copies.
 * Turn off with CANONICAL_REDIRECT=false (e.g. before HTTPS is working).
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isProduction() || ! config('app.canonical_redirect') || ! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $want = parse_url((string) config('app.url'));
        $host = $want['host'] ?? null;
        $scheme = $want['scheme'] ?? 'https';

        if ($host && ($request->getHost() !== $host || $request->getScheme() !== $scheme)) {
            return redirect()->away("{$scheme}://{$host}" . $request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
