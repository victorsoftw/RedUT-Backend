<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StudentOnly
{
    /**
     * Middleware para permitir SOLO estudiantes (rol_id = 3)
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user()) {
            return response()->json([
                'message' => 'No autenticado'
            ], 401);
        }

        // 🔥 SOLO ROL 3 (ESTUDIANTE)
        if ($request->user()->rol_id !== 3) {
            return response()->json([
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 403);
        }

        return $next($request);
    }
}