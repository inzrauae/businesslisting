<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin panel and the website keep separate logins (guards "admin" and "web") in the same
 * browser session, so logging in or out on one side never logs the other side out.
 */
class PickGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse($request->is('admin', 'admin/*') ? 'admin' : 'web');

        return $next($request);
    }
}
