<?php

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => EnsureAdmin::class]);
        // cPanel / shared hosting usually sits behind a proxy for HTTPS
        $middleware->trustProxies(at: '*');
        // after TrustProxies, so HTTPS behind the host's proxy is detected
        $middleware->append(\App\Http\Middleware\CanonicalHost::class);
        // admin panel and website have separate logins; pick the right one before any auth check
        $middleware->prependToGroup('web', \App\Http\Middleware\PickGuard::class);
        $middleware->prependToPriorityList(\Illuminate\Session\Middleware\StartSession::class, \App\Http\Middleware\PickGuard::class);
        $middleware->redirectGuestsTo(fn (Request $r) => match (true) {
            $r->is('admin', 'admin/*') => route('admin.login'),
            $r->is('agent', 'agent/*') => route('agent.login'),
            default => route('login', ['next' => $r->getRequestUri()]),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // the frontend calls /api/* with fetch(): always answer with JSON
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());
        $exceptions->render(function (AuthenticationException $e, Request $r) {
            if ($r->is('api/*')) {
                return response()->json(['message' => 'Please log in first.'], 401);
            }
        });
    })->create();
