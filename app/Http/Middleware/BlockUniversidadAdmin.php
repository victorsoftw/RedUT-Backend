<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BlockUniversidadAdmin
{
    /**
     * Bloquea el acceso a módulos restringidos para personal universitario (tipo_admin = 'universidad').
     * Solo admins RedUT y superadmins pueden pasar.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Si no hay sesión autenticada, continuar (otros middlewares lo manejan)
        if (!$user) {
            return $next($request);
        }

        // Bloquear: rol_id = 2 (admin) Y tipo_admin = 'universidad'
        if ((int) $user->rol_id === 2 && $user->tipo_admin === 'universidad') {
            return response()->json([
                'success' => false,
                'message' => 'El personal universitario no tiene acceso a este módulo.',
            ], 403);
        }

        return $next($request);
    }
}
