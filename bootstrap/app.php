<?php

use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SignOutBlocked;
use App\Http\Middleware\VisitorAddressBehindCloudflare;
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
        $middleware->web(append: [SetLocale::class, SignOutBlocked::class]);

        // Behind a reverse proxy on the home network (e.g. Nginx Proxy Manager),
        // trust its X-Forwarded-Proto and -For headers so URLs use https and limits see the visitor.
        // Host, port and path prefix always come from the request itself.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(VisitorAddressBehindCloudflare::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
