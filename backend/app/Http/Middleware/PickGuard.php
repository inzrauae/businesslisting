<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin panel, the agent area and the website keep separate logins (guards "admin", "agent" and "web")
 * in the same browser session, so logging in or out on one side never logs another side out.
 */
class PickGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse(match (true) {
            $request->is('admin', 'admin/*') => 'admin',
            $request->is('agent', 'agent/*', 'api/agent/*') => 'agent',
            default => 'web',
        });

        return $next($request);
    }
}
