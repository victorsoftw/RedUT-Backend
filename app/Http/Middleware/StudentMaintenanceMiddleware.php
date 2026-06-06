<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;

class StudentMaintenanceMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $infoPath = storage_path('maintenance_info.json');
        
        if (File::exists($infoPath)) {
            // Decodificar info del mantenimiento
            $data = json_decode(File::get($infoPath), true);
            $message = $data['message'] ?? 'El sistema está en mantenimiento. Por favor vuelve más tarde.';
            
            // Checar usuario actual (API)
            $user = Auth::guard('sanctum')->user();
            
            // Si el usuario no está logueado o es Rol 4 (Estudiante), queda bloqueado.
            // Los Superadmins (1) y Coordinadores (2) etc sí pueden pasar.
            $isStudentOrGuest = !$user || $user->rol_id === 4;

            // Excepción: las rutas de login SIEMPRE deben permitirse para que un superadmin pueda iniciar sesión.
            $isLoginRoute = $request->is('api/login');

            if ($isStudentOrGuest && !$isLoginRoute) {
                return response()->json([
                    'message' => $message,
                    'maintenance_mode' => true
                ], 503);
            }
        }

        return $next($request);
    }
}
