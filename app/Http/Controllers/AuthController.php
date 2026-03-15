<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserDevice;
use App\Services\UserRegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    /**
     * Registrar un nuevo usuario
     */
    public function register(Request $request, UserRegistrationService $userRegistration)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
        ]);

        try {
            $user = $userRegistration->registerOrValidateUser($request->only(['nombre', 'email', 'password']));
            event(new Registered($user));

            return response()->json([
                'message' => 'Registro exitoso. Revisa tu correo para verificar tu cuenta.',
                'user' => [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'email' => $user->email,
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Reenvía el correo de verificación para estudiantes al registrarse
     */
    public function resendVerificationEmailEstudiante(Request $request)
    {
        $user = $request->user();

        if ($user->rol_id !== 3) { // Solo estudiantes
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'El correo ya está verificado.'], 400);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Correo de verificación reenviado.']);
    }

    /**
     * Iniciar sesión CON REDIRECCIÓN POR ROL
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        if (!$user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Debes verificar tu correo antes de iniciar sesión.',
                'requires_verification' => true
            ], 403);
        }

        // Verificar si la cuenta está desactivada
        if ($user->estado === 'inactivo') {
            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta a soporte.',
            ], 403);
        }

        // Si es admin o superadmin, generar código de verificación adicional
        if (in_array($user->rol_id, [1, 2])) { // 1=superadmin, 2=admin
            $verificationCode = strtoupper(Str::random(6));
            $user->admin_verification_code = $verificationCode;
            $user->save();

            // Enviar código al correo
            try {
                Mail::send('emails.admin_verification_code', ['code' => $verificationCode], function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Código de verificación de administrador');
                });
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Error al enviar el código de verificación.',
                    'error' => $e->getMessage()
                ], 500);
            }

            return response()->json([
                'message' => 'Se ha enviado un código de verificación a tu correo.',
                'requires_admin_code' => true,
                'email' => $user->email
            ], 200);
        }

        // 🔒 Crear token Sanctum para usuarios normales (estudiantes)
        $token = $user->createToken('auth_token')->plainTextToken;
        $accessToken = $user->tokens()->latest()->first();

        // Obtener información del dispositivo
        $userAgent = $request->header('User-Agent') ?? 'Unknown';
        $ipAddress = $request->ip();

        // Registrar dispositivo (sin duplicar)
        $device = UserDevice::updateOrCreate(
            [
                'user_id' => $user->id,
                'user_agent' => $userAgent,
                'ip_address' => $ipAddress,
            ],
            [
                'device_name' => $this->parseDeviceName($userAgent),
                'last_used_at' => now(),
                'trusted' => false,
                'token_id' => $accessToken->id,
            ]
        );

        // CONSTRUIR FOTO COMPLETA
        $fotoUrl = null;
        if ($user->foto) {
            // Si es URL de Google, devolverla tal cual
            if (str_starts_with($user->foto, 'http')) {
                $fotoUrl = $user->foto;
            } else {
                // Si es ruta local, construir URL completa
                $fotoUrl = asset('storage/' . $user->foto);
            }
        }

        // 🎯 DETERMINAR RUTA DE REDIRECCIÓN SEGÚN ROL
        $redirectRoute = $this->getRedirectRouteByRole($user->rol_id);
        $isAdmin = in_array($user->rol_id, [1, 2]);

        // Respuesta final
        return response()->json([
            'message' => 'Inicio de sesión correcto',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'redirect' => $redirectRoute, // 🎯 NUEVA PROPIEDAD
            'is_admin' => $isAdmin, // 🎯 NUEVA PROPIEDAD
            'user' => [
                'id' => $user->id,
                'nombre' => $user->nombre,
                'apellidos' => $user->apellidos,
                'email' => $user->email,
                'username' => $user->username,
                'matricula' => $user->matricula,
                'foto' => $fotoUrl,
                'genero' => $user->profile->genero ?? null,
                'rol_id' => $user->rol_id,
                'estado' => $user->estado,
                'carrera_id' => $user->carrera_id,
                'universidad_id' => $user->universidad_id,
                'direccion_academica_id' => $user->direccion_academica_id,
                'carrera' => $user->carrera?->nombre,
                'universidad' => $user->universidad?->nombre,
                'direccion' => $user->direccionAcademica?->nombre,
            ],
            'device' => $device,
        ], 200);
    }

    /**
     * 🎯 DETERMINAR RUTA DE REDIRECCIÓN SEGÚN ROL
     */
    private function getRedirectRouteByRole($rolId)
    {
        return match($rolId) {
            1 => '/admin/dashboard',        // Superadmin
            2 => '/admin/dashboard',        // Admin
            3 => '/dashboard',              // Estudiante
            default => '/dashboard',        // Fallback
        };
    }

    /**
     * Reenviar el correo con codigo de verificacion cuando se identifica que el admin intenta iniciar sesión
     */
    public function resendVerificationCodeAdmin(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->rol_id, [1, 2])) { // superadmin o admin
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'El correo ya está verificado.'], 400);
        }

        // Generar nuevo código
        $verificationCode = strtoupper(Str::random(6));
        $user->admin_verification_code = $verificationCode;
        $user->save();

        // Enviar código al correo
        Mail::send('emails.admin_verification_code', ['code' => $verificationCode], function ($message) use ($user) {
            $message->to($user->email)
                ->subject('Código de verificación de administrador');
        });

        return response()->json(['message' => 'Código de verificación reenviado.']);
    }

    /**
     * Verificar el código del admin y devolver token
     */
    public function verifyAdminCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !in_array($user->rol_id, [1, 2])) {
            return response()->json(['message' => 'Usuario no válido.'], 401);
        }

        if (strtoupper($user->admin_verification_code) !== strtoupper($request->code)) {
            return response()->json(['message' => 'Código incorrecto.'], 401);
        }

        // Limpiar código una vez validado
        $user->admin_verification_code = null;
        $user->save();

        // Generar token final
        $token = $user->createToken('auth_token')->plainTextToken;
        $accessToken = $user->tokens()->latest()->first();

        // Registrar dispositivo
        $userAgent = $request->header('User-Agent') ?? 'Unknown';
        $ipAddress = $request->ip();

        $device = UserDevice::updateOrCreate(
            [
                'user_id' => $user->id,
                'user_agent' => $userAgent,
                'ip_address' => $ipAddress,
            ],
            [
                'device_name' => $this->parseDeviceName($userAgent),
                'last_used_at' => now(),
                'trusted' => true, // Admin devices are trusted
                'token_id' => $accessToken->id,
            ]
        );

        // Cargar relaciones
        $user->load('universidad', 'carrera', 'direccionAcademica', 'rol');

        // 🎯 DETERMINAR RUTA DE REDIRECCIÓN
        $redirectRoute = $this->getRedirectRouteByRole($user->rol_id);

        return response()->json([
            'message' => 'Autenticación exitosa',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'redirect' => $redirectRoute, // 🎯 NUEVA PROPIEDAD
            'is_admin' => true, // 🎯 NUEVA PROPIEDAD
            'user' => $user,
            'device' => $device,
        ]);
    }

    /**
     * Ólvide mi contraseña
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'No se encontró un usuario con ese correo.'], 404);
        }

        // Generar token de restablecimiento
        $token = Str::random(60);
        
        // Guardar token en la tabla password_reset_tokens
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now()
            ]
        );

        // Enviar correo con el enlace de restablecimiento
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        $resetLink = $frontendUrl . '/reset-password?token=' . $token . '&email=' . urlencode($user->email);
        
        Mail::send('emails.password_reset', ['link' => $resetLink], function ($message) use ($user) {
            $message->to($user->email)
                ->subject('Restablecimiento de contraseña');
        });

        return response()->json(['message' => 'Se ha enviado un enlace de restablecimiento a tu correo.']);
    }

    /**
     * Restablecer la contraseña
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'No se encontró un usuario con ese correo.'], 404);
        }

        // Verificar el token
        $passwordReset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$passwordReset || !Hash::check($request->token, $passwordReset->token)) {
            return response()->json(['message' => 'Token inválido o expirado.'], 400);
        }

        // Verificar que el token no tenga más de 1 hora
        if (now()->diffInHours($passwordReset->created_at) > 1) {
            return response()->json(['message' => 'El token ha expirado.'], 400);
        }

        // Actualizar la contraseña
        $user->password = Hash::make($request->password);
        $user->save();

        // Eliminar el token usado
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json(['message' => 'Contraseña restablecida con éxito.']);
    }

    /**
     * Cambiar contraseña (usuario autenticado)
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'La contraseña actual es incorrecta.'], 401);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' => 'Contraseña cambiada con éxito.']);
    }

    /**
     * Cerrar sesión
     */
    public function logout(Request $request)
    {
        // Eliminar el token actual
        $request->user()->currentAccessToken()->delete();
        
        return response()->json(['message' => 'Sesión cerrada correctamente']);
    }

    /**
     * Desactivar cuenta temporalmente (después de 4 meses se elimina permanentemente)
     */
    public function deactivateAccount(Request $request)
    {
        $user = $request->user();
        
        if ($user->estado === 'inactivo') {
            return response()->json(['message' => 'La cuenta ya está desactivada.'], 400);
        }

        $user->estado = 'inactivo';
        $user->save();

        // Eliminar todos los tokens
        $user->tokens()->delete();

        return response()->json(['message' => 'Cuenta desactivada correctamente']);
    }

    /**
     * Reactivar cuenta si no han pasado más de 4 meses
     */
    public function reactivateAccount(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        if ($user->estado === 'activo') {
            return response()->json(['message' => 'La cuenta ya está activa.'], 400);
        }

        // Verificar que no hayan pasado 4 meses
        if ($user->deleted_at && now()->diffInMonths($user->deleted_at) >= 4) {
            return response()->json(['message' => 'No es posible reactivar la cuenta. Han pasado más de 4 meses.'], 403);
        }

        $user->estado = 'activo';
        $user->deleted_at = null;
        $user->save();

        // Generar nuevo token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Cuenta reactivada correctamente',
            'access_token' => $token,
            'user' => $user
        ]);
    }

    /**
     * Eliminar cuenta permanentemente
     */
    public function deleteAccount(Request $request)
    {
        $user = $request->user();
        
        // Eliminar todos los tokens
        $user->tokens()->delete();
        
        // Soft delete o hard delete según prefieras
        $user->delete();

        return response()->json(['message' => 'Cuenta eliminada permanentemente']);
    }

    /**
     * Helper: Parsear nombre del dispositivo desde User-Agent
     */
    private function parseDeviceName($userAgent)
    {
        if (str_contains($userAgent, 'iPhone')) return 'iPhone';
        if (str_contains($userAgent, 'iPad')) return 'iPad';
        if (str_contains($userAgent, 'Android')) return 'Android';
        if (str_contains($userAgent, 'Windows')) return 'Windows PC';
        if (str_contains($userAgent, 'Mac')) return 'Mac';
        if (str_contains($userAgent, 'Linux')) return 'Linux';
        
        return 'Dispositivo desconocido';
    }
}