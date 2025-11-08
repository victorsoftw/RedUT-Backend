<?php

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\UserSettingController;
use App\Http\Controllers\UserHobbyController;
use App\Http\Controllers\UserDeviceController;
use App\Http\Controllers\UserTwoFactorController;
use App\Http\Controllers\UserReportController;
use App\Models\User;

// Rutas de autenticación
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rutas de autenticación con Google
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

Route::middleware('auth:sanctum')->get('/google/user', function (Request $request) {
    return $request->user();   
});

// Ruta para verificar el correo electrónico
Route::get('/email/verify/{id}/{hash}', function (Request $request, $id, $hash) {
    // Validar firma del enlace (seguridad)
    if (! $request->hasValidSignature()) {
        return response()->json(['message' => 'Enlace de verificación inválido o caducado.'], 403);
    }

    $user = User::findOrFail($id);

    // Comprobar que el hash coincide con el email
    if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
        return response()->json(['message' => 'Datos de verificación inválidos.'], 403);
    }

    // Marcar verificado (si no lo estaba) y disparar evento Verified
    if (! $user->hasVerifiedEmail()) {
        // marcar como verificado (no dependemos de markEmailAsVerified por compatibilidad)
        $user->email_verified_at = now();
        $user->save();

        event(new Verified($user));
    }
    return response()->json(['message' => 'Correo verificado con éxito.']);
})->name('verification.verify')->middleware('signed');


   // Ruta para verificar el código de administrador
    Route::post('/login-admin/verify-code', [AuthController::class, 'verifyAdminCode'])
        ->middleware('throttle:6,1');

        
// Rutas protegidas - requieren autenticación
Route::middleware('auth:sanctum')->group(function () {

    // Ruta para reenviar el correo de verificación a ususarios estudiantes al registrarse
    Route::post('/email/verification-notification-estudiante', [AuthController::class, 'resendVerificationEmailEstudiante'])
    ->middleware('throttle:6,1') // Limitar a 6 solicitudes por minuto
    ->name('verification.send.estudiante');

    // Ruta para reenviar el correo con codigo de verificacion cuando se identifica que el admin intenta iniciar sesión
    Route::post('/email/verification-notification-admin', [AuthController::class, 'resendVerificationEmailAdmin'])
    ->middleware('throttle:6,1') // Limitar a 6 solicitudes por minuto
    ->name('verification.send.admin');

    // Autenticación
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/desactivar-cuenta', [AuthController::class, 'deactivateAccount']);
    Route::post('/reactivar-cuenta', [AuthController::class, 'reactivateAccount']);
    Route::delete('/eliminar-cuenta', [AuthController::class, 'deleteAccount']);
    
     // Perfil
    Route::get('/perfil', [UserProfileController::class, 'show']);
    Route::put('/perfil', [UserProfileController::class, 'update']);
    Route::post('/perfil/foto', [UserProfileController::class, 'updateFoto']);

    // Settings
    Route::get('/settings', [UserSettingController::class, 'show']);
    Route::put('/settings', [UserSettingController::class, 'update']);

    // Hobbies
    Route::get('/hobbies-me', [UserHobbyController::class, 'index']);
    Route::post('/hobbies', [UserHobbyController::class, 'store']);
    Route::delete('/hobbies/{id}', [UserHobbyController::class, 'destroy']);

    // Seguridad: dispositivos y 2FA
    Route::get('/security/devices', [UserDeviceController::class, 'index']); // lista dispositivos
    Route::post('/security/devices/{id}/trust', [UserDeviceController::class, 'markTrusted']); // marcar como confiable
    Route::delete('/security/devices/{id}', [UserDeviceController::class, 'logoutDevice']); // cerrar sesión en dispositivo

    Route::get('/security/twofactor', [UserTwoFactorController::class, 'show']); // estado 2FA 
    Route::post('/security/twofactor/enable', [UserTwoFactorController::class, 'enable']); // activar 2FA
    Route::post('/security/twofactor/disable', [UserTwoFactorController::class, 'disable']); // desactivar 2FA
    Route::post('/security/twofactor/verify', [UserTwoFactorController::class, 'verify']); // verificar 2FA

    // Reportes
    Route::get('/reports', [UserReportController::class, 'index']);
    Route::post('/reports', [UserReportController::class, 'store']);
    Route::get('/reports/{id}', [UserReportController::class, 'show']);
    Route::delete('/reports/{id}', [UserReportController::class, 'destroy']);
});

