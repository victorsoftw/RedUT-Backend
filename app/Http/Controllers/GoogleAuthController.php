<?php

namespace App\Http\Controllers;
use Laravel\Socialite\Facades\Socialite;
use App\Services\UserRegistrationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle()
    {
        // stateless para evitar dependencia de sesiones en rutas API
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function handleGoogleCallback(UserRegistrationService $userRegistration)
{
    try {
        $googleUser = Socialite::driver('google')->stateless()->user();

        $user = $userRegistration->registerOrValidateUser([
            'nombre' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'google_id' => $googleUser->getId(),
            'google_token' => $googleUser->token,
        ], true);

        // Recargar usuario con relaciones
        $user->load('profile', 'carrera', 'universidad', 'direccionAcademica');

        $token = $user->createToken('google-auth')->plainTextToken;
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');

        $userData = urlencode(json_encode([
            'id' => $user->id,
            'nombre' => $user->nombre,
            'apellidos' => $user->apellidos,
            'email' => $user->email,
            'username' => $user->username,
            'matricula' => $user->matricula,
            'foto' => null, 
            'genero' => $user->profile->genero ?? null,
            'rol_id' => $user->rol_id,
            'estado' => $user->estado,
            'carrera_id' => $user->carrera_id,
            'universidad_id' => $user->universidad_id,
            'direccion_academica_id' => $user->direccion_academica_id,
            'carrera' => $user->carrera?->nombre,
            'universidad' => $user->universidad?->nombre,
            'direccion' => $user->direccionAcademica?->nombre,
        ]));

        return redirect()->away(
            $frontendUrl . '/auth/google/callback?access_token=' . $token . '&user=' . $userData
        );
    } catch (\Exception $e) {
        Log::error('Error en Google callback:', ['error' => $e->getMessage()]);
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        return redirect()->away($frontendUrl . '/login?error=' . urlencode($e->getMessage()));
    }
}
    /**
 * Obtener datos del usuario autenticado (después de Google OAuth)
    */
    public function getAuthenticatedUser(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json(['message' => 'No autenticado'], 401);
        }

        // Cargar relaciones
        $user->load('profile', 'carrera', 'universidad', 'direccionAcademica', 'rol');

        $fotoUrl = null;
    if ($user->foto && !str_starts_with($user->foto, 'http')) {
        // Solo si es ruta local
        $fotoUrl = config('app.url') . '/media/file?path=' . $user->foto;
    }

        return response()->json([
            'id' => $user->id,
            'nombre' => $user->nombre,
            'apellidos' => $user->apellidos,
            'email' => $user->email,
            'username' => $user->username,
            'matricula' => $user->matricula,
            'foto' => $fotoUrl, // URL COMPLETA
            'genero' => $user->profile->genero ?? null, // GÉNERO
            'rol_id' => $user->rol_id,
            'estado' => $user->estado,
            'carrera_id' => $user->carrera_id,
            'universidad_id' => $user->universidad_id,
            'direccion_academica_id' => $user->direccion_academica_id,
            'carrera' => $user->carrera?->nombre,
            'universidad' => $user->universidad?->nombre,
            'direccion' => $user->direccionAcademica?->nombre,
            'google_id' => $user->google_id,
        ], 200);
    }
}




