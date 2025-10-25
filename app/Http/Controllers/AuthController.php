<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\Registered;
use App\Models\UserDevice;

class AuthController extends Controller
{
    /**
     * Registrar un nuevo usuario
     */
    public function register(Request $request)
    {
        //posible modificación: quitar campo nombre al registrarse y extraer 
        //automaticamente del correo, al igual que la matricula o si es posible 
        //usar api de google para registro, pero obvio que el correo
        //a escoger cumpla con el formato y despues pedir los demas campos, el campo
        //email ya habra sido llenado.
        $request->validate([
            'nombre' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'direccion_academica_id' => 'required|exists:direcciones_academicas,id',
            'carrera_id' => 'required|exists:carreras,id',
        ]);
        

        $user = User::create([
            'nombre' => $request->nombre,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'rol_id' => 2, // estudiante por defecto
            'direccion_academica_id' => $request->direccion_academica_id,
            'carrera_id' => $request->carrera_id,
        ]);

        // Dispara evento para enviar email de verificación
        event(new Registered($user));

        return response()->json(['message' => 'Registro exitoso. Revisa tu correo para verificar tu cuenta.'], 201);
    }

    /**
     * Reenvía el correo de verificación para estudiantes al registrarse
     */
    public function resendVerificationEmailEstudiante(Request $request)
    {
        $user = $request->user();

        if ($user->rol_id !== 2) { // Solo estudiantes
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'El correo ya está verificado.'], 400);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Correo de verificación reenviado.']);
    }

    /**
     * Iniciar sesión
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        if (! $user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Debes verificar tu correo antes de iniciar sesión.'], 403);
        }

        // Si es admin, generar código de verificación adicional
        if ($user->rol_id === 1) {
            $verificationCode = Str::random(6);
            $user->admin_verification_code = $verificationCode;
            $user->save();

            // Enviar código al correo
            Mail::send('emails.admin_verification_code', ['code' => $verificationCode], function($message) use ($user) {
                $message->to($user->email)
                        ->subject('Código de verificación de administrador');
            });

            return response()->json([
                'message' => 'Se ha enviado un código de verificación a tu correo.',
                'requires_admin_code' => true
            ], 200);
        }
            // 🔒 Crear token Sanctum
        $token = $user->createToken('auth_token')->plainTextToken;
        $accessToken = $user->tokens()->latest()->first(); // obtenemos el token recién creado

        UserDevice::create([
            'user_id' => $user->id,
            'device_name' => $request->header('User-Agent'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'last_used_at' => now(),
            'trusted' => false,
            'token_id' => $accessToken->id, // vinculamos el token
        ]);

        // 📱 Obtener información del dispositivo
        $userAgent = $request->header('User-Agent');
        $ipAddress = $request->ip();

        // 📋 Registrar o actualizar dispositivo
        $device = UserDevice::updateOrCreate(
        [
            'user_id' => $user->id,
            'user_agent' => $userAgent,
            'ip_address' => $ipAddress,
        ],
        [
            'trusted' => false,
            'device_name' => $userAgent,
            'last_used_at' => now(),
        ]
    );

        // (Opcional) si el dispositivo no es confiable, puedes más adelante enviar aviso por correo
        // Mail::to($user->email)->send(new NewDeviceAlert($device));

        // Respuesta final
        return response()->json([
            'message' => 'Inicio de sesión correcto',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
            'device_registered' => $device,
        ], 200);
    }

    /**
     * Reenviar el correo con codigo de verificacion cuando se identifica que el admin intenta iniciar sesión
     */
    public function resendVerificationEmailAdmin(Request $request)
    {
        $user = $request->user();

        if ($user->rol_id !== 1) { // Solo admin
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'El correo ya está verificado.'], 400);
        }

        // Generar nuevo código
        $verificationCode = Str::random(6);
        $user->admin_verification_code = $verificationCode;
        $user->save();

        // Enviar código al correo
        Mail::send('emails.admin_verification_code', ['code' => $verificationCode], function($message) use ($user) {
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

        if (! $user || $user->rol_id !== 1) {
            return response()->json(['message' => 'Usuario no válido.'], 401);
        }

        if ($user->admin_verification_code !== $request->code) {
            return response()->json(['message' => 'Código incorrecto.'], 401);
        }

        // Limpiar código una vez validado
        $user->admin_verification_code = null;
        $user->save();

        // Generar token final
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    /**
     * Ólvide mi contraseña
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return response()->json(['message' => 'No se encontró un usuario con ese correo.'], 404);
        }

        // Generar token de restablecimiento
        $token = Str::random(60);
        // Aquí deberías guardar el token en una tabla de restablecimiento de contraseñas con expiración

        // Enviar correo con el enlace de restablecimiento
        $resetLink = url('/reset-password?token=' . $token . '&email=' . urlencode($user->email));
        Mail::send('emails.password_reset', ['link' => $resetLink], function($message) use ($user) {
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
        if (! $user) {
            return response()->json(['message' => 'No se encontró un usuario con ese correo.'], 404);
        }

        // Aquí deberías verificar el token con la tabla de restablecimiento de contraseñas

        // Si el token es válido, actualizar la contraseña
        $user->password = Hash::make($request->password);
        $user->save();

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

        if (! Hash::check($request->current_password, $user->password)) {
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
        $request->user()->tokens()->delete();
        return response()->json(['message' => 'Sesión cerrada']);
    }

    /**
     * desactivar cuenta temporalmente(despues de 4 meses se elimina permanentemente)
     */
    public function deactivateAccount(Request $request)
    {
        $user = $request->user();
        if (! $user->activo) {
            return response()->json(['message' => 'La cuenta ya está desactivada.'], 400);
        }

        $user->activo = false;
        $user->deactivated_at = now();
        $user->save();

        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Cuenta desactivada']);
    }

    /**
     * reactivar cuenta si no han pasado mas de 4 meses
     */
    public function reactivateAccount(Request $request)
    {
        $user = $request->user();

        if ($user->activo) {
            return response()->json(['message' => 'La cuenta ya está activa.'], 400);
        }

        if ($user->deactivated_at && now()->diffInMonths($user->deactivated_at) >= 4) {
            return response()->json(['message' => 'No es posible reactivar la cuenta. Han pasado más de 4 meses.'], 403);
        }

        $user->activo = true;
        $user->deactivated_at = null;
        $user->save();

        return response()->json(['message' => 'Cuenta reactivada']);
    }

    /**
     * Eliminar cuenta permanentemente
     */
    public function deleteAccount(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Cuenta eliminada']);
    }
}