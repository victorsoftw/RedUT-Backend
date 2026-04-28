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
use App\Http\Controllers\BlockedUserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MarketplaceInteractionController;
use App\Http\Controllers\GlobalChatController;
use App\Models\User;

// Rutas de autenticación

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


// Rutas de autenticación con Google (Desactivado temporalmente para forzar registro manual)
// Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle']);
// Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);



// En routes/api.php
// Route::middleware('auth:sanctum')->get('/google/user', [GoogleAuthController::class, 'getAuthenticatedUser']);

// Ruta para verificar el correo electrónico (NUEVO FLUJO SEGURO)

Route::get('/email/verify-pending/{token}', [AuthController::class, 'verifyPendingRegistration'])->name('verification.verify_pending');

    

    // Ruta para reenviar el correo de verificación a ususarios estudiantes al registrarse

    Route::post('/email/verification-notification-estudiante', [AuthController::class, 'resendVerificationEmailEstudiante'])

    ->middleware('throttle:6,1') // Limitar a 6 solicitudes por minuto

    ->name('verification.send.estudiante');



    // Ruta para reenviar el correo con codigo de verificacion cuando se identifica que el admin intenta iniciar sesión

    Route::post('/email/verification-notification-admin', [AuthController::class, 'resendVerificationCodeAdmin'])

    ->middleware('throttle:6,1') // Limitar a 6 solicitudes por minuto

    ->name('verification.send.admin');



    // olvide mi contraseña

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);



    // resetear mi contraseña

    Route::post('/reset-password', [AuthController::class, 'resetPassword']);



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

            'rol_id' => $user->rol_id, //  AGREGADO

            'estado' => $user->estado,

            'carrera_id' => $user->carrera_id,

            'carrera' => $user->carrera?->nombre ?? 'Sin carrera',

            'universidad_id' => $user->universidad_id,

            'universidad' => $user->universidad?->nombre ?? 'Sin universidad',

            'direccion_academica_id' => $user->direccion_academica_id,

            'direccion' => $user->direccionAcademica?->nombre ?? 'Sin dirección',

            'followers_count' => $user->followersCount(),

            'following_count' => $user->followingCount(),

            'profile' => $user->profile,

            'settings' => $user->settings,

        ]);

    });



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

    Route::get('/posts/{id}/reactions', [PostController::class, 'getReactions']); // Ver reacciones

    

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

    // ============================================

    Route::get('/conversations', [MessageController::class, 'conversations']);

    Route::get('/conversations/user/{userId}', [MessageController::class, 'getOrCreateConversation']);

    Route::delete('/conversations/{id}', [MessageController::class, 'deleteConversation']);

    

    Route::get('/conversations/{conversationId}/messages', [MessageController::class, 'messages']);

    Route::post('/conversations/{conversationId}/messages', [MessageController::class, 'send']);

    

    Route::put('/messages/{id}', [MessageController::class, 'editMessage']);

    Route::delete('/messages/{id}', [MessageController::class, 'deleteMessage']);

    

    Route::get('/messages/search', [MessageController::class, 'searchMessages']);

    Route::get('/messages/search-users', [MessageController::class, 'searchUsers']);

    

    // Peticiones de Mensajes (No Amigos)

    Route::get('/message-requests', [MessageController::class, 'getRequests']);

    Route::post('/message-requests/{id}/accept', [MessageController::class, 'acceptRequest']);

    Route::post('/message-requests/{id}/reject', [MessageController::class, 'rejectRequest']);

    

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

    Route::get('/users/friends', [FollowerController::class, 'friends']); // Mis amigos (mutuos)

    Route::get('/users/{userId}/friends-status', [FollowerController::class, 'friendStatus']); // Estado de amistad

    

    // ============================================

    // BLOQUEOS

    // ============================================

    Route::post('/users/{userId}/block', [BlockedUserController::class, 'block']);

    Route::delete('/users/{userId}/unblock', [BlockedUserController::class, 'unblock']);

    Route::get('/users/blocked', [BlockedUserController::class, 'blockedList']);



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

    Route::delete('/security/devices/all', [UserDeviceController::class, 'logoutAllDevices']); // cerrar todas las sesiones

    Route::delete('/security/devices/{id}', [UserDeviceController::class, 'logoutDevice']); // cerrar sesión en dispositivo



    Route::get('/security/twofactor', [UserTwoFactorController::class, 'show']); // estado 2FA 

    Route::post('/security/twofactor/enable', [UserTwoFactorController::class, 'enable']); // activar 2FA

    Route::post('/security/twofactor/disable', [UserTwoFactorController::class, 'disable']); // desactivar 2FA

    Route::post('/security/twofactor/verify', [UserTwoFactorController::class, 'verify']); // verificar 2FA



    // Búsquedas

    Route::get('/search/users', [SearchController::class, 'users']);

    Route::get('/search/posts', [SearchController::class, 'posts']);

    Route::get('/search/hashtags', [SearchController::class, 'hashtags']);

    Route::get('/search/marketplace', [SearchController::class, 'marketplace']); // RF-102, RF-140

    Route::get('/search/history', [SearchController::class, 'history']);

    Route::delete('/search/history', [SearchController::class, 'clearHistory']);

    

    // Notificaciones

    Route::get('/notifications', [NotificationController::class, 'index']);

    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);

    Route::put('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);

    Route::put('/notifications/{id}/mark-read', [NotificationController::class, 'markAsRead']);

    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    

    // Reportes

    Route::post('/reports', [ReportController::class, 'store']);

    Route::get('/reports/my', [ReportController::class, 'myReports']);



    // Marketplace

    Route::prefix('marketplace')->group(function () {

        Route::get('/', [MarketplaceController::class, 'index']);

        Route::get('/my-products', [MarketplaceController::class, 'myProducts']);

        Route::post('/', [MarketplaceController::class, 'store']);

        Route::get('/{id}', [MarketplaceController::class, 'show']);

        Route::put('/{id}', [MarketplaceController::class, 'update']);

        Route::delete('/{id}', [MarketplaceController::class, 'destroy']);

        

        // Interacciones

        Route::post('/{id}/status', [MarketplaceController::class, 'toggleStatus']);

        Route::post('/{id}/favorite', [MarketplaceController::class, 'toggleFavorite']);

        Route::post('/{id}/questions', [MarketplaceInteractionController::class, 'storeQuestion']);

        Route::post('/questions/{questionId}/answer', [MarketplaceInteractionController::class, 'answerQuestion']);

        Route::post('/{id}/reviews', [MarketplaceInteractionController::class, 'storeReview']);

    });



    // Chat Global / Universitario (Módulo 12)

    Route::prefix('global-chat')->group(function () {

        Route::get('/global', [GlobalChatController::class, 'fetchGlobal']);

        Route::get('/utc', [GlobalChatController::class, 'fetchUTC']);

        Route::get('/other/{universidadId}', [GlobalChatController::class, 'fetchOther']);

        

        Route::post('/send', [GlobalChatController::class, 'send']);

        Route::post('/send-anonymous', [GlobalChatController::class, 'sendAnonymous']);

        

        Route::post('/{messageId}/react', [GlobalChatController::class, 'react']);

        Route::delete('/{messageId}/react', [GlobalChatController::class, 'unreact']);

        

        Route::get('/online-users', [GlobalChatController::class, 'onlineUsers']);

        Route::get('/anonymous-quota', [GlobalChatController::class, 'checkAnonymousQuota']);

    });

   });


// ============================================
// RUTAS DE ADMINISTRADOR
// ============================================

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () { 

    // Modulo 1: Autenticación y Acceso (Las rutas de login/password están en AuthController y son públicas/generales)
    
    // Modulo 2: Moderación de Publicaciones
    Route::prefix('posts')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminPostController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\AdminPostController::class, 'show']);
        Route::post('/{id}/hide', [\App\Http\Controllers\AdminPostController::class, 'hide']);
        Route::post('/{id}/restore', [\App\Http\Controllers\AdminPostController::class, 'restore']);
        Route::delete('/{id}', [\App\Http\Controllers\AdminPostController::class, 'destroy']);
    });

    // Modulo 3: Moderación de Comentarios
    Route::prefix('comments')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminCommentController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\AdminCommentController::class, 'show']);
        Route::post('/{id}/restore', [\App\Http\Controllers\AdminCommentController::class, 'restore']);
        Route::delete('/{id}', [\App\Http\Controllers\AdminCommentController::class, 'destroy']);
    });

    // Modulo 4: Moderación de Chat Global
    Route::prefix('global-chat')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminGlobalChatController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\AdminGlobalChatController::class, 'show']);
        Route::post('/{id}/restore', [\App\Http\Controllers\AdminGlobalChatController::class, 'restore']);
        Route::delete('/{id}', [\App\Http\Controllers\AdminGlobalChatController::class, 'destroy']);
    });

    // Modulo 5: Moderación de Marketplace
    Route::prefix('marketplace')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminMarketplaceController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\AdminMarketplaceController::class, 'show']);
        Route::post('/{id}/restore', [\App\Http\Controllers\AdminMarketplaceController::class, 'restore']);
        Route::delete('/{id}', [\App\Http\Controllers\AdminMarketplaceController::class, 'destroy']);
    });

    // Modulo 6: Gestión de Reportes
    Route::prefix('reports')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminReportController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\AdminReportController::class, 'show']);
        Route::put('/{id}/status', [\App\Http\Controllers\AdminReportController::class, 'updateStatus']);
        Route::put('/{id}/note', [\App\Http\Controllers\AdminReportController::class, 'addNote']);
    });

    // Modulo 7: Gestión de Usuarios Estudiantes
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

    // Modulo 8: Gestión de Sanciones
    Route::prefix('sanctions')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminSanctionController::class, 'index']);
        Route::post('/warn', [\App\Http\Controllers\AdminSanctionController::class, 'warn']);
        Route::post('/suspend', [\App\Http\Controllers\AdminSanctionController::class, 'suspend']);
        Route::post('/{id}/reactivate', [\App\Http\Controllers\AdminSanctionController::class, 'reactivate']);
    });

    // Modulo 9: Estadísticas Generales
    Route::prefix('stats')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboardStats']);
        Route::get('/real-time', [AdminController::class, 'realTimeStats']);
        Route::get('/export-pdf', [AdminController::class, 'exportPdfReport']);
    });

    // Modulo 10: Log de Actividad
    Route::prefix('logs')->group(function () {
        Route::get('/activity', [AdminController::class, 'systemActivity']);
        Route::get('/security', [AdminController::class, 'securityLogs']);
    });

    // Modulo 11: Perfil
    Route::prefix('profile')->group(function () {
        Route::get('/', [AdminController::class, 'getProfile']);
        Route::post('/', [AdminController::class, 'updateProfile']);
    });

    // 🎓 GESTIÓN ACADÉMICA (próximamente)
    Route::prefix('academic')->group(function () {
        // Carreras, universidades, direcciones académicas...
    });
});


// ==========================================================
// MODULOS DE COORDINADOR (Rol 3)
// ==========================================================
Route::middleware(['auth:sanctum', 'role:3'])->prefix('coordinator')->group(function () {
    
    // Modulo 2: Gestión de Eventos
    Route::prefix('events')->group(function () {
        Route::get('/', [App\Http\Controllers\CoordinatorEventController::class, 'index']);
        Route::post('/', [App\Http\Controllers\CoordinatorEventController::class, 'store']);
        Route::put('/{id}', [App\Http\Controllers\CoordinatorEventController::class, 'update']);
        Route::delete('/{id}', [App\Http\Controllers\CoordinatorEventController::class, 'destroy']);
        Route::post('/{eventId}/comments/{commentId}/reply', [App\Http\Controllers\CoordinatorEventController::class, 'replyComment']);
    });
    
    // Modulo 3: Gestión de Noticias y Anuncios
    Route::prefix('news')->group(function () {
        Route::get('/', [App\Http\Controllers\CoordinatorNewsController::class, 'index']);
        Route::post('/', [App\Http\Controllers\CoordinatorNewsController::class, 'store']);
        Route::put('/{id}', [App\Http\Controllers\CoordinatorNewsController::class, 'update']);
        Route::delete('/{id}', [App\Http\Controllers\CoordinatorNewsController::class, 'destroy']);
        Route::post('/{newsId}/comments/{commentId}/reply', [App\Http\Controllers\CoordinatorNewsController::class, 'replyComment']);
    });
    
    // Modulo 4: Estadísticas de mis publicaciones
    Route::get('stats', [App\Http\Controllers\CoordinatorStatsController::class, 'index']);

    // Modulo 5: Perfil
    Route::prefix('profile')->group(function () {
        Route::get('/', [App\Http\Controllers\CoordinatorProfileController::class, 'show']);
        Route::put('/', [App\Http\Controllers\CoordinatorProfileController::class, 'update']);
        Route::get('/publications', [App\Http\Controllers\CoordinatorProfileController::class, 'publications']);
        Route::post('/change-password', [App\Http\Controllers\CoordinatorProfileController::class, 'changePassword']);
        Route::get('/notifications', [App\Http\Controllers\CoordinatorProfileController::class, 'notifications']);
    });
});

// Rutas Públicas (para Estudiantes/Todos)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('events', [App\Http\Controllers\CoordinatorEventController::class, 'index']);
    Route::get('news', [App\Http\Controllers\CoordinatorNewsController::class, 'index']);
});

// ==========================================================
// MODULOS DE SUPERADMIN (Rol 1)
// ==========================================================
Route::middleware(['auth:sanctum'])->prefix('superadmin')->group(function () {
    // Coordinadores
    Route::prefix('coordinators')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'store']);
        Route::put('/{id}', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'update']);
        Route::post('/{id}/change-password', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'changePassword']);
        Route::post('/{id}/toggle-status', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'toggleStatus']);
    });

    // Administradores
    Route::prefix('admins')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdminAdminController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\SuperAdminAdminController::class, 'store']);
        Route::put('/{id}', [\App\Http\Controllers\SuperAdminAdminController::class, 'update']);
        Route::post('/{id}/change-password', [\App\Http\Controllers\SuperAdminAdminController::class, 'changePassword']);
        Route::post('/{id}/toggle-status', [\App\Http\Controllers\SuperAdminAdminController::class, 'toggleStatus']);
    });

    // Mantenimiento y Respaldos
    Route::prefix('maintenance')->group(function () {
        Route::post('/backup', [\App\Http\Controllers\SuperAdminMaintenanceController::class, 'generateBackup']);
        Route::get('/backups', [\App\Http\Controllers\SuperAdminMaintenanceController::class, 'getBackups']);
        Route::post('/toggle', [\App\Http\Controllers\SuperAdminMaintenanceController::class, 'toggleMaintenance']);
        Route::post('/clear-cache', [\App\Http\Controllers\SuperAdminMaintenanceController::class, 'clearCache']);
    });

    // Logs
    Route::prefix('logs')->group(function () {
        Route::get('/errors', [\App\Http\Controllers\SuperAdminLogController::class, 'getErrorLogs']);
        Route::get('/security', [\App\Http\Controllers\SuperAdminLogController::class, 'getSecurityLogs']);
    });

    // Estadísticas
    Route::prefix('stats')->group(function () {
        Route::get('/advanced', [\App\Http\Controllers\SuperAdminStatsController::class, 'advancedStats']);
    });

    // Notificaciones Masivas
    Route::prefix('notifications')->group(function () {
        Route::post('/massive', [\App\Http\Controllers\SuperAdminNotificationController::class, 'sendMassive']);
    });
});
