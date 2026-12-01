<?php

use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Models\SystemErrorLog;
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
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin.auth' => EnsureAdminAuthenticated::class,
        ]);
    })
    ->withCommands()
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $error): void {
            SystemErrorLog::record(
                'error',
                $error->getMessage(),
                class_basename($error),
                [
                    'file' => $error->getFile(),
                    'line' => $error->getLine(),
                ]
            );
        });
    })->create();
