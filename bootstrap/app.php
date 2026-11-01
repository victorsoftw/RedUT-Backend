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

        // No existe una ruta web "login": en la API, un usuario sin sesión recibe 401 en JSON
        // (el frontend lo detecta y regresa al login) en lugar de intentar una redirección.
        $middleware->redirectGuestsTo(
            fn (\Illuminate\Http\Request $request) => $request->is('api/*') ? null : rtrim((string) env('APP_FRONTEND_URL', '/'), '/') . '/login'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // La API siempre responde JSON, con el código HTTP correcto que genera Laravel:
        // 401 (sesión vencida), 403, 404, 422 (validación con "errors"), 429 (límite), etc.
        // En producción (APP_DEBUG=false) los errores 500 NO exponen mensaje interno ni stack trace;
        // con APP_DEBUG=true Laravel sí incluye el detalle para depurar en local.
        $exceptions->shouldRenderJsonWhen(
            fn (\Illuminate\Http\Request $request, \Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
    