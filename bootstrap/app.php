<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {
        // Confiar en todos los proxies (Railway, Cloudflare) para detectar HTTPS
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role'               => \App\Http\Middleware\CheckRole::class,
            'admin'              => \App\Http\Middleware\AdminMiddleware::class,
            'student'            => \App\Http\Middleware\StudentOnly::class,
            'block.universidad'  => \App\Http\Middleware\BlockUniversidadAdmin::class,
        ]);
        $middleware->api(append: [
            \App\Http\Middleware\UpdateUserOnlineStatus::class,
            \App\Http\Middleware\StudentMaintenanceMiddleware::class,
        ]);
        
    })
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ], 500);
            }
        });
    })->create();
    