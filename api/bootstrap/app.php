<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'authentication.jwt.auth' => \App\Http\Middleware\Authentication::class,
            'can' => \App\Http\Middleware\Authorization::class,
            'apiKey' => \App\Http\Middleware\ApiKeyMiddleware::class,
            'log.api' => \App\Http\Middleware\LogApiActivity::class,
        ]);
        $middleware->append(\Illuminate\Http\Middleware\HandleCors::class);
        // Language of the response's messages (X-Locale: kh / en).
        $middleware->append(\App\Http\Middleware\SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
