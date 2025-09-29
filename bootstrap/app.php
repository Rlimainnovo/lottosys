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
    ->withMiddleware(function (Middleware $middleware) {
        // Confia nos proxies (Cloudflare/ELB/Nginx) e usa os headers corretos
        $middleware->trustProxies(
            at: '*', // ou a lista de IPs do seu proxy
            headers: Request::HEADER_X_FORWARDED_AWS_ELB // sem ELB/CF use HEADER_X_FORWARDED_ALL
        );
        // (opcional) $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
