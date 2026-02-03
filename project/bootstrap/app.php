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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.admin' => \App\Http\Middleware\AuthenticateAdmin::class,
            'auth.client' => \App\Http\Middleware\AuthenticateClient::class,
            'auth.contractor' => \App\Http\Middleware\AuthenticateContractor::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'verify.client' => \App\Http\Middleware\VerifyClient::class,
            'verify.contractor' => \App\Http\Middleware\VerifyContractor::class,
            'super.admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
        ]);
        
        // Apply locale middleware globally to web routes
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
