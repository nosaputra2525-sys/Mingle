<?php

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

        /*
        |--------------------------------------------------------------------------
        | Redirect Guest Based on Portal
        |--------------------------------------------------------------------------
        */

        $middleware->redirectGuestsTo(function (Request $request) {

            // Admin Portal (termasuk area Superadmin /sistem dan audit log)
            if ($request->is('admin') || $request->is('admin/*') || $request->is('sistem') || $request->is('sistem/*') || $request->is('audit-log')) {
                return route('admin.login');
            }

            // Provider Portal
            if ($request->is('provider') || $request->is('provider/*')) {
                return route('provider.login');
            }

            // Customer Portal (Default)
            return route('login');
        });

    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

    })
    ->create();
