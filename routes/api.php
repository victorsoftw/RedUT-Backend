<?php

use Illuminate\Support\Facades\Route;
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
use App\Http\Controllers\UserController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FollowerController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ReportController;
use App\Models\User;

// Rutas de autenticación
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rutas de autenticación con Google
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

// En routes/api.php
Route::middleware('auth:sanctum')->get('/google/user', [GoogleAuthController::class, 'getAuthenticatedUser']);

// Ruta para verificar el correo electrónico
Route::get('/email/verify/{id}/{hash}', function (Request $request, $id, $hash) {
    // Validar firma del enlace (seguridad)
    if (! $request->hasValidSignature()) {
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        return redirect()->away($frontendUrl . '/login?error=' . urlencode('Enlace de verificación inválido o expirado'));
    }

    $user = User::findOrFail($id);

    // Comprobar que el hash coincide con el email
    if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        return redirect()->away($frontendUrl . '/login?error=' . urlencode('Datos de verificación inválidos'));
    }

    // Marcar verificado (si no lo estaba) y disparar evento Verified
    if (! $user->hasVerifiedEmail()) {
        $user->email_verified_at = now();
        $user->save();

        event(new Verified($user));
    }

    // ✅ REDIRIGIR AL FRONTEND con éxito
    $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
    return redirect()->away($frontendUrl . '/email/verified');
    
})->name('verification.verify')->middleware('signed');
    
    // Ruta para reenviar el correo de verificación a ususarios estudiantes al registrarse
    Route::post('/email/verification-notification-estudiante', [AuthController::class, 'resendVerificationEmailEstudiante'])
    ->middleware('throttle:6,1') // Limitar a 6 solicitudes por minuto
    ->name('verification.send.estudiante');

    // Ruta para reenviar el correo con codigo de verificacion cuando se identifica que el admin intenta iniciar sesión
    Route::post('/email/verification-notification-admin', [AuthController::class, 'resendVerificationCodeAdmin'])
    ->middleware('throttle:6,1') // Limitar a 6 solicitudes por minuto
    ->name('verification.send.admin');

   // Ruta para verificar el código de administrador
    Route::post('/login-admin/verify-code', [AuthController::class, 'verifyAdminCode'])
        ->middleware('throttle:6,1');
        
// Rutas protegidas - requieren autenticación
Route::middleware('auth:sanctum')->group(function () {

     // TEST ROUTE
    Route::get('/test/posts', [App\Http\Controllers\PostTestController::class, 'test']);

    // ============================================
    // USUARIO ACTUAL
    // ============================================
     Route::get('/user', function (Request $request) {
        $user = $request->user();
        $user->load('carrera', 'profile', 'settings');
        
        return response()->json([
            'id' => $user->id,
            'nombre' => $user->nombre,
            'apellidos' => $user->apellidos,
            'username' => $user->username,
            'email' => $user->email,
            'matricula' => $user->matricula,
            'foto' => $user->foto ? asset('storage/' . $user->foto) : null,
            'genero' => $user->profile->genero ?? null,
            'rol_id' => $user->rol_id, // ✅ AGREGADO
            'estado' => $user->estado,
            'carrera_id' => $user->carrera_id,
            'carrera' => $user->carrera->nombre ?? 'Sin carrera',
            'universidad_id' => $user->universidad_id,
            'universidad' => $user->universidad->nombre ?? 'Sin universidad',
            'direccion_academica_id' => $user->direccion_academica_id,
            'direccion' => $user->direccionAcademica->nombre ?? 'Sin dirección',
            'followers_count' => $user->followersCount(),
            'following_count' => $user->followingCount(),
            'profile' => $user->profile,
            'settings' => $user->settings,
        ]);
    });

    // olvide mi contraseña
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);

    // resetear mi contraseña
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    // cambiar mi contraseña(sin haber olvdado y estando en mi perfil)
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/desactivar-cuenta', [AuthController::class, 'deactivateAccount']);
    Route::post('/reactivar-cuenta', [AuthController::class, 'reactivateAccount']);
    Route::delete('/eliminar-cuenta', [AuthController::class, 'deleteAccount']);
    
    // ============================================
    // PERFIL
    // ============================================
    Route::delete('/perfil/foto', [UserProfileController::class, 'deleteFoto']);
    Route::get('/perfil', [UserProfileController::class, 'show']);
    Route::put('/perfil', [UserProfileController::class, 'update']);
    Route::post('/perfil/foto', [UserProfileController::class, 'updateFoto']);
    //Route::post('/perfil/foto-portada', [UserProfileController::class, 'updateCoverPhoto']);
    Route::get('/perfil/{username}', [UserProfileController::class, 'showByUsername']);
    Route::delete('/user/photo', [UserProfileController::class, 'deleteFoto']);

    // Búsqueda de usuarios
    Route::get('/users/search', [UserController::class, 'search']);

    // Sugerencias de usuarios
    Route::get('/users/suggestions', [UserController::class, 'suggestions']);

    // ============================================
    // SETTINGS
    // ============================================
    Route::get('/settings', [UserSettingController::class, 'show']);
    Route::put('/settings', [UserSettingController::class, 'update']);
    
    // ============================================
    // POSTS
    // ============================================
    Route::get('/posts', [PostController::class, 'index']); // Feed (query: filter=todos|amigos|mi_carrera)
    Route::post('/posts', [PostController::class, 'store']); // Crear post
    Route::get('/posts/{id}', [PostController::class, 'show']); // Ver post específico
    Route::put('/posts/{id}', [PostController::class, 'update']); // Editar post
    Route::delete('/posts/{id}', [PostController::class, 'destroy']); // Eliminar post
    Route::get('/users/{userId}/posts', [PostController::class, 'getUserPosts']); // Posts de un usuario específico

    // Likes y reacciones en posts
    Route::post('/posts/{id}/like', [PostController::class, 'toggleLike']); // Dar/quitar like
    Route::post('/posts/{id}/react', [PostController::class, 'react']); // Agregar reacción (emoji)
    Route::delete('/posts/{id}/react', [PostController::class, 'removeReaction']); // Quitar reacción
    
    // ============================================
    // COMENTARIOS
    // ============================================
    Route::get('/posts/{postId}/comments', [CommentController::class, 'index']); // Ver comentarios
    Route::post('/posts/{postId}/comments', [CommentController::class, 'store']); // Crear comentario
    Route::put('/posts/{postId}/comments/{commentId}', [CommentController::class, 'update']); // Editar comentario
    Route::delete('/posts/{postId}/comments/{commentId}', [CommentController::class, 'destroy']); // Eliminar comentario
    Route::post('/posts/{postId}/comments/{commentId}/like', [CommentController::class, 'toggleLike']); // Like a comentario
    Route::post('/comments/replies/{id}/like', [CommentController::class, 'toggleReplyLike']);
    
    // Respuestas a comentarios
    Route::post('/posts/{postId}/comments/{commentId}/replies', [CommentController::class, 'storeReply']); // Responder comentario
    Route::put('/posts/{postId}/comments/{commentId}/replies/{replyId}', [CommentController::class, 'updateReply']); // Editar respuesta
    Route::delete('/posts/{postId}/comments/{commentId}/replies/{replyId}', [CommentController::class, 'destroyReply']); // Eliminar respuesta

    // ============================================
    // SISTEMA DE MENSAJERÍA
    Route::get('/conversations', [MessageController::class, 'conversations']);
    Route::get('/conversations/user/{userId}', [MessageController::class, 'getOrCreateConversation']);
    Route::get('/conversations/{conversationId}/messages', [MessageController::class, 'messages']);
    Route::post('/conversations/{conversationId}/messages', [MessageController::class, 'send']);
    Route::get('/messages/search', [MessageController::class, 'searchUsers']);
    
    // ============================================
    // SISTEMA DE SEGUIR
    // ============================================
    Route::post('/users/{userId}/follow', [FollowerController::class, 'follow']); // Seguir usuario
    Route::delete('/users/{userId}/follow', [FollowerController::class, 'unfollow']); // Dejar de seguir
    Route::get('/users/{userId}/following', [FollowerController::class, 'following']); // Lista de seguidos
    Route::get('/users/{userId}/followers', [FollowerController::class, 'followers']); // Lista de seguidores
    Route::get('/users/{userId}/follow-status', [FollowerController::class, 'status']); // Estado de seguimiento
    Route::get('/users/suggestions', [FollowerController::class, 'suggestions']); // Sugerencias de amigos
    
    // Mis listas (sin parámetro = usuario actual)
    Route::get('/following', [FollowerController::class, 'following']); // Mis seguidos
    Route::get('/followers', [FollowerController::class, 'followers']); // Mis seguidores

    // Obtener listas de opciones para el perfil
    Route::get('/sentimental-statuses', [CatalogoController::class, 'getSentimentalStatuses']);
    Route::get('/actividades-extracurriculares', [CatalogoController::class, 'getExtracurricularActivities']);

    // Hobbies
    Route::get('/hobbies-me', [UserHobbyController::class, 'index']);
    Route::post('/hobbies', [UserHobbyController::class, 'store']);
    Route::delete('/hobbies/{id}', [UserHobbyController::class, 'destroy']);
    Route::get('/hobbies', [UserHobbyController::class, 'getAllHobbies']);

    // Seguridad: dispositivos y 2FA
    Route::get('/security/devices', [UserDeviceController::class, 'index']); // lista dispositivos
    Route::post('/security/devices/{id}/trust', [UserDeviceController::class, 'markTrusted']); // marcar como confiable
    Route::delete('/security/devices/{id}', [UserDeviceController::class, 'logoutDevice']); // cerrar sesión en dispositivo

    Route::get('/security/twofactor', [UserTwoFactorController::class, 'show']); // estado 2FA 
    Route::post('/security/twofactor/enable', [UserTwoFactorController::class, 'enable']); // activar 2FA
    Route::post('/security/twofactor/disable', [UserTwoFactorController::class, 'disable']); // desactivar 2FA
    Route::post('/security/twofactor/verify', [UserTwoFactorController::class, 'verify']); // verificar 2FA

    // Busquedas
    Route::get('/search/users', [SearchController::class, 'users']);
    Route::get('/search/posts', [SearchController::class, 'posts']);
    Route::get('/search/hashtags', [SearchController::class, 'hashtags']);
    Route::get('/search/history', [SearchController::class, 'history']);
    Route::delete('/search/history', [SearchController::class, 'clearHistory']);
    
    // Reportes
    Route::post('/reports', [ReportController::class, 'store']);
    Route::get('/reports/my', [ReportController::class, 'myReports']);
   });


// ============================================
// RUTAS DE ADMINISTRADOR
// ============================================
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    
    // 📊 DASHBOARD Y ESTADÍSTICAS
    Route::get('/dashboard/stats', [AdminController::class, 'dashboardStats']);
    Route::get('/dashboard/activity', [AdminController::class, 'systemActivity']);
    Route::get('/dashboard/security-logs', [AdminController::class, 'securityLogs']);
    Route::get('/dashboard/real-time-stats', [AdminController::class, 'realTimeStats']);
    
    // 👥 GESTIÓN DE USUARIOS
    Route::prefix('users')->group(function () {
        Route::get('/', [AdminUserController::class, 'index']);
        Route::get('/trashed', [AdminUserController::class, 'trashed']);
        Route::get('/{id}', [AdminUserController::class, 'show']);
        Route::put('/{id}', [AdminUserController::class, 'update']);
        Route::delete('/{id}', [AdminUserController::class, 'destroy']);
        Route::post('/{id}/restore', [AdminUserController::class, 'restore']);
        Route::post('/{id}/force-delete', [AdminUserController::class, 'forceDelete']);
        Route::post('/{id}/change-password', [AdminUserController::class, 'changePassword']);
        Route::post('/{id}/toggle-status', [AdminUserController::class, 'toggleStatus']);
        Route::post('/{id}/verify-email', [AdminUserController::class, 'verifyEmail']);
    });
    
    // 📝 GESTIÓN DE CONTENIDO (próximamente)
    Route::prefix('content')->group(function () {
        // Posts, comentarios, reportes...
    });
    
    // 🎓 GESTIÓN ACADÉMICA (próximamente)
    Route::prefix('academic')->group(function () {
        // Carreras, universidades, direcciones académicas...
    });
});
