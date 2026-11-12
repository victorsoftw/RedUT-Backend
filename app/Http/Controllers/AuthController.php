<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserDevice;
use App\Models\FailedLoginAttempt;
use App\Models\BlockedIp;
use App\Services\UserRegistrationService;
use App\Mail\WelcomeMail;
use App\Mail\DeleteAccountCodeMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    // ============================================================
    // RF-001, RF-009, RF-010: REGISTRO SEGURO
    // El usuario NO se crea en BD hasta que verifica su email.
    // ============================================================

    /**
     * Detecta los datos del estudiante a partir de su correo institucional
     * (universidad, carrera, nivel, graduación) para mostrarlos en el registro
     * mientras escribe. No crea nada ni envía correos.
     * Sirve para todas las universidades: el formato lo decide el backend.
     */
    public function detectarCorreo(Request $request, UserRegistrationService $userRegistration)
    {
        $request->validate([
            'email'        => 'required|string|max:120',
            'anio_ingreso' => 'nullable|integer',
            'carrera_id'   => 'nullable|integer',
        ]);

        try {
            $data = $userRegistration->validateAndExtractData([
                'email'        => $request->email,
                'nombre'       => '',
                'anio_ingreso' => $request->anio_ingreso,
                'carrera_id'   => $request->carrera_id,
            ]);
        } catch (\App\Exceptions\RegistroRequiereDatosException $e) {
            // Correo válido, pero el estudiante debe elegir año y/o carrera (UTNay)
            return response()->json([
                'valid'    => true,
                'completo' => false,
                'requiere' => $e->requiere,
                'opciones' => $e->opciones,
                'preview'  => $e->parcial,
                'message'  => $e->getMessage(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['valid' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'valid' => true,
            'completo' => true,
            'preview' => [
                'universidad'  => $data['_universidad_nombre'] ?? null,
                'direccion'    => $data['_direccion_nombre'] ?? null,
                'carrera'      => $data['_carrera_nombre'] ?? null,
                'nivel'        => $data['_nivel'] ?? null,
                'anio_ingreso' => $data['anio_ingreso'] ?? null,
                'tipo_plan'    => $data['_tipo_plan'] ?? null,
                'cuatrimestre' => $data['_cuatrimestre_actual'] ?? null,
                'graduacion'   => $data['_fecha_graduacion_formato'] ?? null,
            ],
        ]);
    }

    /**
     * PASO 1 DEL REGISTRO:
     * Valida el correo institucional, extrae la info del estudiante
     * y la guarda en caché. Envía email con enlace de verificación.
     * El usuario NO se registra en BD en este paso.
     */
    public function register(Request $request, UserRegistrationService $userRegistration)
    {
        $request->validate([
            'nombre'            => 'required|string|max:255',
            'email'             => 'required|email',
            'password'          => 'required|min:8|confirmed',
        ]);

        $email = strtolower(trim($request->email));

        // Verificar que el correo no esté ya registrado
        if (User::where('email', $email)->exists()) {
            return response()->json([
                'message' => 'Este correo ya tiene una cuenta registrada. Intenta iniciar sesión.',
            ], 422);
        }

        // Verificar si ya hay un registro pendiente para este email (evitar spam)
        $emailCacheKey = 'pending_reg_email:' . md5($email);
        if (Cache::has($emailCacheKey)) {
            return response()->json([
                'message' => 'Ya te enviamos un correo de verificación. Revisa tu bandeja de entrada o espera para reenviar.',
                'email'   => $email,
            ], 429); // Too Many Requests
        }

        // Validar correo y extraer datos SIN guardar en BD (RF-010)
        try {
            $userData = $userRegistration->validateAndExtractData([
                'nombre'       => $request->nombre,
                'email'        => $email,
                'password'     => $request->password,
                // Solo se usan en universidades cuyo correo no trae año/carrera (UTNay);
                // en la UTC siempre se toman del correo.
                'anio_ingreso' => $request->input('anio_ingreso'),
                'carrera_id'   => $request->input('carrera_id'),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // Generar token único para este registro pendiente
        $token = Str::random(64);

        // Guardar datos en caché por 24 horas (cifrados)
        Cache::put('pending_reg:' . $token, encrypt(json_encode($userData)), now()->addHours(24));
        Cache::put($emailCacheKey, $token, now()->addMinutes(3)); // Cooldown 3 min para reenvío

        // URL de verificación (apunta al backend, que luego redirige al frontend)
        $verificationLink = url('/api/email/verify-pending/' . $token);

        // Enviar email de verificación
        try {
            Mail::send('emails.verify_registration', [
                'link'  => $verificationLink,
                'nombre' => $userData['nombre'],
                'preview' => [
                    'carrera'    => $userData['_carrera_nombre']     ?? null,
                    'direccion'  => $userData['_direccion_nombre']   ?? null,
                    'nivel'      => $userData['_nivel']              ?? null,
                    'tipo_plan'  => $userData['_tipo_plan']          ?? null,
                    'graduacion' => $userData['_fecha_graduacion_formato'] ?? null,
                ],
            ], function ($message) use ($email) {
                $message->to($email)->subject('✉️ Verifica tu correo para unirte a RedUT');
            });
        } catch (\Exception $e) {
            // Si el correo falla, limpiar caché y devolver error
            Cache::forget('pending_reg:' . $token);
            Cache::forget($emailCacheKey);
            Log::error('❌ Error al enviar email de verificación de registro', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Error al enviar el correo de verificación. Intenta de nuevo más tarde.',
            ], 500);
        }

        Log::info('📧 Email de verificación de registro pendiente enviado', ['email' => $email]);

        return response()->json([
            'message' => 'Te enviamos un correo de verificación. Haz clic en el enlace para completar tu registro.',
            'email'   => $email,
            // Datos para mostrar en la UI sin haber guardado nada en BD
            'preview' => [
                'universidad' => $userData['_universidad_nombre_corto'] ?? null,
                'carrera'     => $userData['_carrera_nombre']           ?? null,
                'direccion'   => $userData['_direccion_nombre']         ?? null,
                'nivel'       => $userData['_nivel']                    ?? null,
                'tipo_plan'   => $userData['_tipo_plan']                ?? null,
                'graduacion'  => $userData['_fecha_graduacion_formato'] ?? null,
            ],
        ], 200);
    }

    // ============================================================
    // RF-009, RF-010: PASO 2 — VERIFICAR EMAIL Y CREAR USUARIO
    // ============================================================

    /**
     * PASO 2 DEL REGISTRO:
     * El estudiante hace clic en el enlace del email.
     * Se crea el usuario en BD y se envía email de bienvenida.
     */
    public function verifyPendingRegistration(string $token, UserRegistrationService $userRegistration)
    {
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');

        // Buscar datos en caché
        $cached = Cache::get('pending_reg:' . $token);

        if (!$cached) {
            return redirect()->away(
                $frontendUrl . '/signup?error=' . urlencode('El enlace de verificación ha expirado o ya fue usado. Regístrate de nuevo.')
            );
        }

        try {
            $userData = json_decode(decrypt($cached), true);

            // Verificar race condition: ¿el email ya está registrado?
            if (User::where('email', $userData['email'])->exists()) {
                Cache::forget('pending_reg:' . $token);
                Cache::forget('pending_reg_email:' . md5($userData['email']));
                return redirect()->away(
                    $frontendUrl . '/login?info=' . urlencode('Este correo ya está registrado. Inicia sesión.')
                );
            }

            // ✅ CREAR USUARIO EN BD (solo aquí, después de verificar)
            $user = $userRegistration->createUserFromData($userData, markVerified: true);

            // Limpiar caché
            Cache::forget('pending_reg:' . $token);
            Cache::forget('pending_reg_email:' . md5($userData['email']));

            // Enviar email de bienvenida DESACTIVADO TEMPORALMENTE (Límite Resend)
            /*
            try {
                Mail::to($user->email)->send(new WelcomeMail($user));
                Log::info('✅ Email de bienvenida enviado tras verificación', ['email' => $user->email]);
            } catch (\Exception $e) {
                Log::error('❌ Error al enviar email de bienvenida', ['error' => $e->getMessage()]);
                // No fallamos el registro si el email de bienvenida falla
            }
            */

            Log::info('✅ Usuario registrado exitosamente tras verificación de email', [
                'id'    => $user->id,
                'email' => $user->email,
            ]);

            return redirect()->away($frontendUrl . '/email/verified?registered=true');
        } catch (\Exception $e) {
            Log::error('❌ Error en verifyPendingRegistration', ['error' => $e->getMessage()]);
            return redirect()->away(
                $frontendUrl . '/signup?error=' . urlencode('Ocurrió un error al verificar. Intenta registrarte de nuevo.')
            );
        }
    }

    // ============================================================
    // RF-006: REENVIAR CORREO DE VERIFICACIÓN (pre-registro)
    // No requiere auth (el usuario aún no está en BD)
    // ============================================================

    /**
     * Reenvía el correo de verificación para un registro pendiente.
     * Recibe el email como parámetro (NO requiere token de auth).
     */
    public function resendVerificationEmailEstudiante(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $email = strtolower(trim($request->email));
        $emailCacheKey = 'pending_reg_email:' . md5($email);

        // Verificar si existe un registro pendiente
        $existingToken = Cache::get($emailCacheKey);

        if (!$existingToken) {
            // Verificar si ya está completamente registrado
            $user = User::where('email', $email)->first();
            if ($user && $user->hasVerifiedEmail()) {
                return response()->json(['message' => 'Este correo ya está verificado. Inicia sesión.'], 400);
            }
            return response()->json([
                'message' => 'No hay un registro pendiente para este correo. Regístrate de nuevo.',
            ], 404);
        }

        $cached = Cache::get('pending_reg:' . $existingToken);
        if (!$cached) {
            Cache::forget($emailCacheKey);
            return response()->json([
                'message' => 'Tu registro ha expirado. Por favor regístrate de nuevo.',
            ], 400);
        }

        $userData = json_decode(decrypt($cached), true);

        // Generar nuevo token
        $newToken = Str::random(64);

        // Actualizar caché
        Cache::forget('pending_reg:' . $existingToken);
        Cache::put('pending_reg:' . $newToken, encrypt(json_encode($userData)), now()->addHours(24));
        Cache::put($emailCacheKey, $newToken, now()->addMinutes(3));

        // Reenviar email
        $verificationLink = url('/api/email/verify-pending/' . $newToken);
        Mail::send('emails.verify_registration', [
            'link'   => $verificationLink,
            'nombre' => $userData['nombre'],
            'preview' => [
                'carrera'    => $userData['_carrera_nombre']          ?? null,
                'direccion'  => $userData['_direccion_nombre']        ?? null,
                'nivel'      => $userData['_nivel']                   ?? null,
                'tipo_plan'  => $userData['_tipo_plan']               ?? null,
                'graduacion' => $userData['_fecha_graduacion_formato'] ?? null,
            ],
        ], function ($message) use ($email) {
            $message->to($email)->subject('✉️ Re-enviamos: Verifica tu correo en RedUT');
        });

        return response()->json(['message' => 'Correo de verificación reenviado exitosamente.']);
    }

    // ============================================================
    // RF-005, RF-007: LOGIN CON DETECCIÓN DE ROL Y 2FA PARA ADMINS
    // ============================================================

    /**
     * Iniciar sesión con detección de rol.
     * - Estudiantes: token directo.
     * - Admins/Superadmins: código 2FA por email antes del token.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|string|email',
            'password' => 'required|string',
        ]);

        $ip    = $request->ip();
        $email = $request->email;

        // ─── RF-367: Verificar si la IP está bloqueada ───────────────────────
        if (BlockedIp::isBlocked($ip)) {
            FailedLoginAttempt::log($email, 'ip_bloqueada');
            return response()->json([
                'message' => 'Tu dirección IP ha sido bloqueada temporalmente por exceso de intentos fallidos. Intenta más tarde.',
            ], 429);
        }

        // Demasiados intentos fallidos contra esta cuenta desde esta IP
        if (FailedLoginAttempt::tooManyAttemptsFor($email, $ip)) {
            return response()->json([
                'message' => 'Demasiados intentos fallidos para esta cuenta. Espera 10 minutos o restablece tu contraseña.',
            ], 429);
        }

        $user = User::where('email', $email)->first();

        // ─── RF-367: Credenciales incorrectas → registrar intento ────────────
        if (!$user || !Hash::check($request->password, $user->password)) {
            $userId = $user?->id;
            FailedLoginAttempt::log($email, 'credenciales_incorrectas', $userId);

            // Auto-bloqueo de la IP solo ante un volumen masivo de fallos (ver FailedLoginAttempt)
            if (FailedLoginAttempt::shouldBlockIp($ip)) {
                BlockedIp::autoBlock($ip, "Bloqueo automático: " . FailedLoginAttempt::IP_BLOCK_THRESHOLD . "+ intentos fallidos en 10 minutos (último: '{$email}')");
                Log::warning("[RF-367] IP {$ip} bloqueada automáticamente por intentos fallidos.", ['email' => $email]);
            }

            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        if (!$user->hasVerifiedEmail()) {
            return response()->json([
                'message'               => 'Debes verificar tu correo antes de iniciar sesión.',
                'requires_verification' => true,
                'email'                 => $user->email,
            ], 403);
        }

        // Cuenta desactivada
        if ($user->estado === 'inactivo') {
            return response()->json([
                'message'             => 'Tu cuenta está temporalmente desactivada.',
                'can_reactivate'      => true,
            ], 403);
        }

        // Cuenta suspendida por un administrador. Antes no se revisaba aquí y el
        // estudiante suspendido podía volver a entrar sin problema.
        if ($user->estado === 'suspendido') {
            $sancion = \App\Models\UserSanction::where('user_id', $user->id)
                ->where('estado', 'activa')
                ->whereIn('tipo', ['suspension_temporal', 'suspension_permanente'])
                ->latest('fecha_inicio')
                ->first();

            // La suspensión temporal ya terminó: se reactiva la cuenta automáticamente
            if ($sancion && $sancion->tipo === 'suspension_temporal' && $sancion->fecha_fin && $sancion->fecha_fin->isPast()) {
                $sancion->update(['estado' => 'cumplida']);
                $user->estado = 'activo';
                $user->save();
            } else {
                $hasta = ($sancion && $sancion->fecha_fin)
                    ? ' hasta el ' . $sancion->fecha_fin->timezone('America/Mazatlan')->format('d/m/Y H:i')
                    : '';
                return response()->json([
                    'message'   => 'Tu cuenta está suspendida' . $hasta . '. Si crees que es un error, escribe a soporte@redut.com.mx.',
                    'suspended' => true,
                ], 403);
            }
        }

        // Cuenta dada de baja
        if ($user->estado === 'baja') {
            return response()->json([
                'message' => 'Esta cuenta fue dada de baja. Si crees que es un error, escribe a soporte@redut.com.mx.',
            ], 403);
        }

        // ============================================================
        // RF-005: DETECCIÓN DE ROL - Admin/Superadmin → 2FA
        // ============================================================
        if (in_array($user->rol_id, [1, 2])) { // 1=superadmin, 2=admin
            $verificationCode = strtoupper(Str::random(6));
            $user->admin_verification_code = $verificationCode;
            \Illuminate\Support\Facades\Cache::put('admin2fa:' . $user->id, true, now()->addMinutes(10)); // el código vale 10 minutos
            $user->save();

            try {
                Mail::send('emails.admin_verification_code', ['code' => $verificationCode], function ($message) use ($user) {
                    $message->to($user->email)->subject('🔐 Código de verificación — RedUT Admin');
                });
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Error al enviar el código de verificación.',
                    'error'   => $this->safeError($e),
                ], 500);
            }

            return response()->json([
                'message'             => 'Se ha enviado un código de verificación a tu correo de administrador.',
                'requires_admin_code' => true,
                'email'               => $user->email,
                'redirect'            => '/admin/verify-code',
                'is_admin'            => true,
            ], 200);
        }

        // ============================================================
        // ESTUDIANTE: Generar token Sanctum directamente
        // ============================================================
        $newToken = $user->createToken('auth_token');
        $token    = $newToken->plainTextToken;

        // Registrar/actualizar dispositivo
        [$device, $isNewDevice, $isFirstDevice] = $this->trackDevice($user, $request, $newToken->accessToken->id);
        $ipAddress = $request->ip();

        if ($isNewDevice && !$isFirstDevice) {
            // RF-092 y RF-093: Notificar por UI y Correo el inicio desde nuevo dispositivo
            // App notification
            event(new \App\Events\UserGeneratedNotification(
                $user->id,
                'security_alert',
                'Nuevo inicio de sesión detectado desde ' . $device->device_name . ' (' . $ipAddress . ').',
                'user_device',
                $device->id
            ));
            
            // Email notification (respetando configuración de privacidad)
            $wantsEmail = true;
            if ($user->settings) {
                if (!$user->settings->email_notifications) {
                    $wantsEmail = false;
                } else {
                    $prefs = $user->settings->notification_preferences;
                    if (is_array($prefs) && isset($prefs['email_new_device']) && !$prefs['email_new_device']) {
                        $wantsEmail = false;
                    }
                }
            }

            if ($wantsEmail) {
                try {
                    Mail::raw("Se detectó un nuevo inicio de sesión a tu cuenta de RedUT desde:\n\nDispositivo: {$device->device_name}\nIP: {$ipAddress}\nFecha: " . now()->format('d/m/Y H:i') . "\n\nSi no fuiste tú, por favor cambia tu contraseña y contacta a soporte.", function ($message) use ($user) {
                        $message->to($user->email)->subject('⚠️ Alerta de Seguridad - Nuevo inicio de sesión');
                    });
                } catch (\Exception $e) {}
            }
        }

        // Construir URL de foto
        $fotoUrl = $this->buildFotoUrl($user->foto);

        return response()->json([
            'message'      => 'Inicio de sesión correcto',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'redirect'     => '/dashboard',
            'is_admin'     => false,
            'user'         => $this->buildUserResponse($user),
            'device'       => $device,
        ], 200);
    }

    // ============================================================
    // RF-007: VERIFICAR CÓDIGO 2FA DEL ADMINISTRADOR
    // ============================================================

    /**
     * Verifica el código 2FA del admin y devuelve token de acceso.
     */
    public function verifyAdminCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code'  => 'required|string|size:6',
        ]);

        $ip    = $request->ip();
        $email = $request->email;

        // ─── RF-367: Verificar IP bloqueada antes de validar código ─────────
        if (BlockedIp::isBlocked($ip)) {
            FailedLoginAttempt::log($email, 'ip_bloqueada_2fa');
            return response()->json([
                'message' => 'Tu dirección IP ha sido bloqueada temporalmente.',
            ], 429);
        }

        $user = User::where('email', $email)->first();

        if (!$user || !in_array($user->rol_id, [1, 2])) {
            return response()->json(['message' => 'Usuario no válido.'], 401);
        }

        // El código solo vale 10 minutos desde que se envió
        if ($user->admin_verification_code && ! \Illuminate\Support\Facades\Cache::has('admin2fa:' . $user->id)) {
            $user->admin_verification_code = null;
            $user->save();
            return response()->json(['message' => 'El código expiró. Inicia sesión otra vez para recibir uno nuevo.'], 401);
        }

        if (! $user->admin_verification_code
            || ! hash_equals(strtoupper($user->admin_verification_code), strtoupper($request->code))) {
            // Registrar intento fallido de 2FA
            FailedLoginAttempt::log($email, 'codigo_2fa_incorrecto', $user->id);

            // Demasiados códigos incorrectos: el código deja de servir y hay que iniciar sesión otra vez
            if (FailedLoginAttempt::tooManyAttemptsFor($email, $ip)) {
                $user->admin_verification_code = null;
                $user->save();
            }

            if (FailedLoginAttempt::shouldBlockIp($ip)) {
                BlockedIp::autoBlock($ip, "Bloqueo automático: " . FailedLoginAttempt::IP_BLOCK_THRESHOLD . "+ intentos fallidos (2FA) (último: '{$email}')");
            }

            return response()->json(['message' => 'Código incorrecto.'], 401);
        }

        // Limpiar código ya validado
        $user->admin_verification_code = null;
        $user->save();

        // Generar token
        $newToken = $user->createToken('auth_token');
        $token    = $newToken->plainTextToken;

        // El admin ya pasó 2FA: el dispositivo queda como confiable
        [$device] = $this->trackDevice($user, $request, $newToken->accessToken->id, true);

        $user->load('universidad', 'carrera', 'direccionAcademica', 'rol');

        return response()->json([
            'message'      => 'Autenticación exitosa',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'redirect'     => '/admin/dashboard',
            'is_admin'     => true,
            'user'         => $this->buildUserResponse($user),
            'device'       => $device,
        ]);
    }

    // ============================================================
    // REENVIAR CÓDIGO 2FA PARA ADMINS (ya existe sesión pendiente)
    // ============================================================

    public function resendVerificationCodeAdmin(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user || !in_array($user->rol_id, [1, 2])) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $verificationCode = strtoupper(Str::random(6));
        $user->admin_verification_code = $verificationCode;
            \Illuminate\Support\Facades\Cache::put('admin2fa:' . $user->id, true, now()->addMinutes(10)); // el código vale 10 minutos
        $user->save();

        Mail::send('emails.admin_verification_code', ['code' => $verificationCode], function ($message) use ($user) {
            $message->to($user->email)->subject('🔐 Nuevo código de verificación — RedUT Admin');
        });

        return response()->json(['message' => 'Código de verificación reenviado.']);
    }

    // ============================================================
    // RF-006: RECUPERACIÓN DE CONTRASEÑA
    // ============================================================

    /** Solicitar enlace de restablecimiento de contraseña */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            // Por seguridad, responder igual si no existe
            return response()->json(['message' => 'Si ese correo existe, te enviaremos el enlace de restablecimiento.']);
        }

        $token = Str::random(60);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        $resetLink   = $frontendUrl . '/reset-password?token=' . $token . '&email=' . urlencode($user->email);

        Mail::send('emails.password_reset', ['link' => $resetLink], function ($message) use ($user) {
            $message->to($user->email)->subject('🔑 Restablecimiento de contraseña — RedUT');
        });

        return response()->json(['message' => 'Si ese correo existe, te enviaremos el enlace de restablecimiento.']);
    }

    /** Restablecer la contraseña usando el token del email */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'token'    => 'required|string',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            // Mismo mensaje que un token inválido: no revelar qué correos están registrados
            return response()->json(['message' => 'Token inválido o expirado.'], 400);
        }

        $passwordReset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$passwordReset || !Hash::check($request->token, $passwordReset->token)) {
            return response()->json(['message' => 'Token inválido o expirado.'], 400);
        }

        // El token expira en 1 hora
        if (\Carbon\Carbon::parse($passwordReset->created_at)->diffInMinutes(now()) > 60) {
            return response()->json(['message' => 'El enlace ha expirado. Solicita uno nuevo.'], 400);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json(['message' => 'Contraseña restablecida exitosamente. Ya puedes iniciar sesión.']);
    }

    // ============================================================
    // RF-157: CAMBIAR CONTRASEÑA (usuario autenticado)
    // ============================================================

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'La contraseña actual es incorrecta.'], 401);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        // RF-092 y RF-093: Notificar
        event(new \App\Events\UserGeneratedNotification(
            $user->id,
            'security_alert',
            'Tu contraseña ha sido actualizada.',
            'user',
            $user->id
        ));

        try {
            Mail::raw("Tu contraseña de RedUT ha sido cambiada recientemente.\n\nSi no reconoces esta actividad, por favor acude inmediatamente a Coordinación para resguardar tu cuenta.", function ($message) use ($user) {
                $message->to($user->email)->subject('🔒 Tu contraseña ha sido cambiada');
            });
        } catch (\Exception $e) {}

        return response()->json(['message' => 'Contraseña cambiada correctamente.']);
    }

    // ============================================================
    // RF-158: CERRAR SESIÓN
    // ============================================================

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    // ============================================================
    // RF-161, RF-162: DESACTIVAR / REACTIVAR / ELIMINAR CUENTA
    // ============================================================

    /** Desactivar cuenta temporalmente */
    public function deactivateAccount(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Contraseña incorrecta.'], 403);
        }

        if ($user->estado === 'inactivo') {
            return response()->json(['message' => 'La cuenta ya está desactivada.'], 400);
        }

        $user->estado     = 'inactivo';
        $user->deleted_at = now(); // Para calcular 4 meses límite de reactivación
        $user->save();

        // Revocar todos los tokens
        $user->tokens()->delete();

        return response()->json(['message' => 'Cuenta desactivada. Tienes 4 meses para reactivarla.']);
    }

    /** Reactivar cuenta (si no pasaron 4 meses) */
    public function reactivateAccount(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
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
        if ($user->deleted_at && \Carbon\Carbon::parse($user->deleted_at)->diffInMonths(now()) >= 4) {
            return response()->json([
                'message' => 'No es posible reactivar la cuenta. Han pasado más de 4 meses desde la desactivación.',
            ], 403);
        }

        $user->estado     = 'activo';
        $user->deleted_at = null;
        $user->save();

        $newToken = $user->createToken('auth_token');
        $token    = $newToken->plainTextToken;
        $this->trackDevice($user, $request, $newToken->accessToken->id);

        return response()->json([
            'message'      => 'Cuenta reactivada correctamente.',
            'access_token' => $token,
            'user'         => $this->buildUserResponse($user),
        ]);
    }

    /** Paso 1: Solicitar eliminación de cuenta (Genera código 2FA) */
    public function requestAccountDeletion(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Contraseña incorrecta.'], 403);
        }

        // Generar código de 6 dígitos aleatorio
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Guardar en caché por 15 minutos usando el ID del usuario
        Cache::put('delete_account_' . $user->id, $code, now()->addMinutes(15));

        // Enviar correo
        try {
            Mail::to($user->email)->send(new DeleteAccountCodeMail($user, $code));
        } catch (\Exception $e) {
            Log::error('Error al enviar código de eliminación de cuenta', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return response()->json(['message' => 'Error al enviar el correo. Por favor intenta más tarde.'], 500);
        }

        return response()->json(['message' => 'Se ha enviado un código de verificación a tu correo institucional.']);
    }

    /** Paso 2: Confirmar eliminación permanente con código 2FA */
    public function deleteAccount(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $user = $request->user();
        $cacheKey = 'delete_account_' . $user->id;
        $cachedCode = Cache::get($cacheKey);

        if (!$cachedCode || $cachedCode !== $request->code) {
            return response()->json(['message' => 'El código de verificación es incorrecto o ha expirado.'], 403);
        }

        // Código correcto, proceder a borrar
        Cache::forget($cacheKey);

        $user->tokens()->delete();
        $user->delete(); // Soft delete

        return response()->json(['message' => 'Cuenta eliminada permanentemente.']);
    }

    // ============================================================
    // HELPERS PRIVADOS
    // ============================================================

    /**
     * Construye el array de respuesta del usuario con todos sus datos académicos.
     * Incluye RF-008: fecha_ingreso, fecha_graduacion_esperada, tipo_plan.
     */
    private function buildUserResponse(User $user): array
    {
        $user->loadMissing(['carrera', 'universidad', 'direccionAcademica', 'profile']);

        // Determinar tipo de plan
        $tipoPlan = null;
        if ($user->duracion_plan_meses) {
            $tipoPlan = $user->duracion_plan_meses <= 40
                ? 'Nuevo (3 años 4 meses)'
                : 'Antiguo (3 años 8 meses)';
        }

        return [
            'id'                        => $user->id,
            'nombre'                    => $user->nombre,
            'apellidos'                 => $user->apellidos,
            'email'                     => $user->email,
            'username'                  => $user->username,
            'matricula'                 => $user->matricula,
            'foto'                      => $this->buildFotoUrl($user->foto),
            'genero'                    => $user->profile?->genero ?? null,
            'rol_id'                    => $user->rol_id,
            'tipo_admin'                => $user->tipo_admin,
            'estado'                    => $user->estado,

            // Datos académicos (RF-008)
            'carrera_id'                => $user->carrera_id,
            'carrera'                   => $user->carrera?->nombre,
            'universidad_id'            => $user->universidad_id,
            'universidad'               => $user->universidad?->nombre,
            'universidad_corto'         => $user->universidad?->nombre_corto ?? 'UTC',
            'direccion_academica_id'    => $user->direccion_academica_id,
            'direccion'                 => $user->direccionAcademica?->nombre,
            'nivel_actual'              => $user->nivel_actual,
            'anio_ingreso'              => $user->anio_ingreso,
            'fecha_ingreso'             => $user->fecha_ingreso,
            'fecha_graduacion_esperada' => $user->fecha_graduacion_esperada,
            'duracion_plan_meses'       => $user->duracion_plan_meses,
            'tipo_plan'                 => $tipoPlan,
        ];
    }

    /** Construye la URL pública de la foto de perfil */
    private function buildFotoUrl(?string $foto): ?string
    {
        if (!$foto) return null;
        if (str_starts_with($foto, 'http')) return $foto; // URL de Google
        return config('app.url') . '/media/file?path=' . $foto;
    }

    /**
     * Registra o actualiza el dispositivo desde el que se inicia sesión.
     *
     * El equipo se reconoce por el header X-Device-Id (un identificador aleatorio que
     * el frontend guarda en el navegador). Así el mismo equipo no se toma como "nuevo"
     * cuando el navegador se actualiza y cambia su User-Agent. Si no llega el header
     * (clientes viejos), se reconoce por User-Agent como antes.
     *
     * @return array{0: UserDevice, 1: bool, 2: bool} [dispositivo, esNuevo, esElPrimeroDeLaCuenta]
     */
    private function trackDevice(User $user, Request $request, int $tokenId, bool $trusted = false): array
    {
        $userAgent = (string) ($request->header('User-Agent') ?: 'Unknown');
        $deviceId  = (string) $request->header('X-Device-Id', '');
        if (! preg_match('/^[A-Za-z0-9-]{16,64}$/', $deviceId)) {
            $deviceId = null;
        }

        $isFirstDevice = ! UserDevice::where('user_id', $user->id)->exists();

        $device = null;
        if ($deviceId) {
            $device = UserDevice::where('user_id', $user->id)->where('device_id', $deviceId)->first();
        }
        if (! $device) {
            // Sin identificador (versión vieja del frontend) o registros anteriores a él:
            // se reconoce el mismo navegador por su User-Agent.
            $device = UserDevice::where('user_id', $user->id)
                ->where('user_agent', $userAgent)
                ->when($deviceId, fn ($q) => $q->whereNull('device_id'))
                ->latest('last_used_at')
                ->first();
        }

        $isNewDevice = ! $device;
        $device ??= new UserDevice(['user_id' => $user->id]);

        $device->fill([
            'device_id'    => $deviceId ?? $device->device_id,
            'user_agent'   => $userAgent,
            'device_name'  => $this->parseDeviceName($userAgent),
            'ip_address'   => $request->ip(),
            'last_used_at' => now(),
            'token_id'     => $tokenId,
            'trusted'      => $trusted || (bool) $device->trusted,
        ]);
        $device->save();

        return [$device, $isNewDevice, $isFirstDevice];
    }

    /** Detecta el nombre del dispositivo desde el User-Agent */
    private function parseDeviceName(string $userAgent): string
    {
        $os = match (true) {
            str_contains($userAgent, 'iPhone')  => 'iPhone',
            str_contains($userAgent, 'iPad')    => 'iPad',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac')     => 'Mac',
            str_contains($userAgent, 'Linux')   => 'Linux',
            default                             => null,
        };

        $browser = match (true) {
            str_contains($userAgent, 'Instagram')                                   => 'Instagram',
            str_contains($userAgent, 'FBAN') || str_contains($userAgent, 'FBAV')    => 'Facebook',
            str_contains($userAgent, 'WhatsApp')                                    => 'WhatsApp',
            str_contains($userAgent, 'Edg/')                                        => 'Edge',
            str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera')   => 'Opera',
            str_contains($userAgent, 'SamsungBrowser')                              => 'Samsung Internet',
            str_contains($userAgent, 'Firefox') || str_contains($userAgent, 'FxiOS')=> 'Firefox',
            str_contains($userAgent, 'Chrome') || str_contains($userAgent, 'CriOS') => 'Chrome',
            str_contains($userAgent, 'Safari')                                      => 'Safari',
            default                                                                 => null,
        };

        if ($os && $browser) return "{$browser} en {$os}";
        return $os ?? $browser ?? 'Dispositivo desconocido';
    }
}




