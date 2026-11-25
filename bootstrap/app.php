<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Resolve the institute after the session starts but before implicit
        // model binding can fetch tenant-owned records.
        $middleware->web(replace: [
            \Illuminate\Routing\Middleware\SubstituteBindings::class => \App\Http\Middleware\ResolveTenant::class,
        ]);
        $middleware->validateCsrfTokens(except: ['billing/razorpay/webhook']);
        $middleware->alias([
            'subscription.readonly' => \App\Http\Middleware\EnsureSubscriptionAllowsWrite::class,
            'role.access' => \App\Http\Middleware\EnsureRoleAccess::class,
            'portal.student' => \App\Http\Middleware\ResolvePortalStudent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
