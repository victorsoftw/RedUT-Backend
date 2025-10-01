<?php

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\UserSettingController;
use App\Http\Controllers\UserHobbyController;
use App\Http\Controllers\UserDeviceController;
use App\Http\Controllers\UserTwoFactorController; 
use App\Http\Controllers\UserReportController;  
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use App\Models\User;

// Rutas de autenticación
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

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

// Ruta para reenviar el correo de verificación
Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return response()->json(['message' => 'Correo de verificación enviado']);
})->middleware(['auth:sanctum', 'throttle:6,1'])->name('verification.send');

// Ruta para verificar el código de administrador
Route::post('/admin/verify-code', [AuthController::class, 'verifyAdminCode']);

// Rutas protegidas - requieren autenticación
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/desactivar-cuenta', [AuthController::class, 'deactivateAccount']);
    Route::post('/reactivar-cuenta', [AuthController::class, 'reactivateAccount']);
    Route::delete('/eliminar-cuenta', [AuthController::class, 'deleteAccount']);
    
     // Perfil
    Route::get('/perfil', [UserProfileController::class, 'show']);
    Route::put('/perfil', [UserProfileController::class, 'update']);
    Route::post('/perfil/foto', [UserProfileController::class, 'updateFoto']);

    // Hobbies
    Route::get('/hobbies-me', [UserHobbyController::class, 'index']);
    Route::post('/hobbies', [UserHobbyController::class, 'store']);
    Route::delete('/hobbies/{id}', [UserHobbyController::class, 'destroy']);

    // Settings
    Route::get('/settings', [UserSettingController::class, 'show']);
    Route::put('/settings', [UserSettingController::class, 'update']);

    // Seguridad: dispositivos y 2FA
    Route::get('/security/devices', [UserDeviceController::class, 'index']);
    Route::post('/security/devices/{id}/trust', [UserDeviceController::class, 'markTrusted']);
    Route::delete('/security/devices/{id}', [UserDeviceController::class, 'logoutDevice']);

    Route::get('/security/twofactor', [UserTwoFactorController::class, 'show']);
    Route::post('/security/twofactor/enable', [UserTwoFactorController::class, 'enable']);
    Route::post('/security/twofactor/disable', [UserTwoFactorController::class, 'disable']);

    // Reportes
    Route::get('/reports', [UserReportController::class, 'index']);
    Route::post('/reports', [UserReportController::class, 'store']);

});
