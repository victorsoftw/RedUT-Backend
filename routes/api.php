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
use App\Http\Controllers\FeedbackController;
use App\Models\User;


// Rutas de autenticación
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:email-send');
Route::post('/register/detectar', [AuthController::class, 'detectarCorreo'])->middleware('throttle:30,1'); // datos que se muestran mientras escribe el correo
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');


// Rutas de autenticación con Google (Desactivado temporalmente para forzar registro manual de forma mas segura)
// Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle']);
// Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);
// Route::middleware('auth:sanctum')->get('/google/user', [GoogleAuthController::class, 'getAuthenticatedUser']);


// Ruta para verificar el correo electrónico (NUEVO FLUJO SEGURO)
Route::get('/email/verify-pending/{token}', [AuthController::class, 'verifyPendingRegistration'])->name('verification.verify_pending');

    // Ruta para reenviar el correo de verificación a ususarios estudiantes al registrarse
    Route::post('/email/verification-notification-estudiante', [AuthController::class, 'resendVerificationEmailEstudiante'])
    ->middleware('throttle:email-send')
    ->name('verification.send.estudiante');

    // Ruta para reenviar el correo con codigo de verificacion cuando se identifica que el admin intenta iniciar sesión
    Route::post('/email/verification-notification-admin', [AuthController::class, 'resendVerificationCodeAdmin'])
    ->middleware('throttle:email-send')
    ->name('verification.send.admin');

    // olvide mi contraseña
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:email-send');

    // resetear mi contraseña
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth-code');


   // Ruta para verificar el código de administrador
    Route::post('/login-admin/verify-code', [AuthController::class, 'verifyAdminCode'])
        ->middleware('throttle:auth-code');

        
// Rutas protegidas - requieren autenticación
Route::middleware('auth:sanctum')->group(function () {

    // USUARIO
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
            'universidad_corto' => \App\Models\Universidad::nombreCortoDe($user->universidad_id),
            'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
            'genero' => $user->profile->genero ?? null,
            'rol_id' => $user->rol_id,
            'tipo_admin' => $user->tipo_admin,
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
    Route::post('/eliminar-cuenta/solicitar', [AuthController::class, 'requestAccountDeletion']);
    Route::delete('/eliminar-cuenta', [AuthController::class, 'deleteAccount']);

    // PERFIL
    Route::delete('/perfil/foto', [UserProfileController::class, 'deleteFoto']);
    Route::get('/perfil', [UserProfileController::class, 'show']);
    Route::put('/perfil', [UserProfileController::class, 'update']);
    Route::post('/perfil/foto', [UserProfileController::class, 'updateFoto']);

    // Foto de portada (banner del perfil)
    Route::post('/perfil/foto-portada', [UserProfileController::class, 'updateCoverPhoto']);
    Route::put('/perfil/foto-portada/posicion', [UserProfileController::class, 'updateCoverPosition']);
    Route::delete('/perfil/foto-portada', [UserProfileController::class, 'deleteCoverPhoto']);
    Route::get('/perfil/{username}', [UserProfileController::class, 'showByUsername']);
    Route::delete('/user/photo', [UserProfileController::class, 'deleteFoto']);

    // Búsqueda de usuarios
    Route::get('/users/search', [UserController::class, 'search']);

    // Sugerencias de usuarios: la ruta activa está más abajo (FollowerController@suggestions).
    // Aquí había otra con la misma URL que Laravel ignoraba porque la última registrada gana.

    // SETTINGS
    Route::get('/settings', [UserSettingController::class, 'show']);
    Route::put('/settings', [UserSettingController::class, 'update']);

    // POSTS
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
    

    // COMENTARIOS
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


    // SISTEMA DE MENSAJERÍA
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


    // SISTEMA DE SEGUIR
    Route::post('/users/{userId}/follow', [FollowerController::class, 'follow']); // Seguir usuario
    Route::delete('/users/{userId}/follow', [FollowerController::class, 'unfollow']); // Dejar de seguir
    Route::get('/users/{userId}/following', [FollowerController::class, 'following']); // Lista de seguidos
    Route::get('/users/{userId}/followers', [FollowerController::class, 'followers']); // Lista de seguidores
    Route::get('/users/{userId}/follow-status', [FollowerController::class, 'status']); // Estado de seguimiento
    Route::get('/users/suggestions', [FollowerController::class, 'suggestions']); // Sugerencias de amigos
    

    // Solicitudes de seguimiento (Cuentas Privadas)
    Route::post('/users/{userId}/accept-follow', [FollowerController::class, 'acceptRequest']);
    Route::post('/users/{userId}/reject-follow', [FollowerController::class, 'rejectRequest']);
    Route::delete('/users/{userId}/remove-follower', [FollowerController::class, 'removeFollower']);
    

    // Mis listas (sin parámetro = usuario actual)
    Route::get('/following', [FollowerController::class, 'following']); // Mis seguidos
    Route::get('/followers', [FollowerController::class, 'followers']); // Mis seguidores
    Route::get('/users/friends', [FollowerController::class, 'friends']); // Mis amigos (mutuos)
    Route::get('/users/{userId}/friends-status', [FollowerController::class, 'friendStatus']); // Estado de amistad
    

    // BLOQUEOS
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

    //Route::get('/security/twofactor', [UserTwoFactorController::class, 'show']); // estado 2FA 
    //Route::post('/security/twofactor/enable', [UserTwoFactorController::class, 'enable']); // activar 2FA
    //Route::post('/security/twofactor/disable', [UserTwoFactorController::class, 'disable']); // desactivar 2FA
    //Route::post('/security/twofactor/verify', [UserTwoFactorController::class, 'verify']); // verificar 2FA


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
    

    // Reportes y Sanciones (módulo "Mis Reportes y Sanciones" del plan)
    Route::post('/reports', [ReportController::class, 'store']);
    Route::get('/reports/my', [ReportController::class, 'myReports']);
    Route::get('/sanctions/my', [ReportController::class, 'mySanctions']);
    Route::get('/sanctions/my-appeals', [\App\Http\Controllers\SanctionAppealController::class, 'myAppeals']);
    Route::post('/sanctions/{sanctionId}/appeal', [\App\Http\Controllers\SanctionAppealController::class, 'store']);


    // Marketplace
    Route::prefix('marketplace')->group(function () {
        Route::get('/', [MarketplaceController::class, 'index']);
        Route::get('/my-products', [MarketplaceController::class, 'myProducts']);
        Route::get('/favorites', [MarketplaceController::class, 'favorites']); // RF-131 — DEBE IR ANTES DE /{id}

        // C2: Categorías con estado de restricción y permisos individuales
        Route::get('/categories', [\App\Http\Controllers\MarketplacePermissionRequestController::class, 'categories']);
        Route::get('/permission-requests/my-status', [\App\Http\Controllers\MarketplacePermissionRequestController::class, 'myStatus']);
        Route::post('/permission-requests', [\App\Http\Controllers\MarketplacePermissionRequestController::class, 'store']);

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

    // Buzón de quejas / Feedback
    Route::post('/feedback', [FeedbackController::class, 'store']);

   });


// ============================================
// RUTAS DE ADMINISTRADOR
// ============================================

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () { 

    // Modulo 1: Autenticación y Acceso (Las rutas de login/password están en AuthController y son públicas/generales)
    
    // ─── MÓDULOS BLOQUEADOS PARA PERSONAL UNIVERSITARIO ───────────────────────
    // El middleware 'block.universidad' rechaza con 403 a usuarios con
    // tipo_admin = 'universidad'. Solo pueden acceder admins RedUT y superadmins.

    // Modulo 2: Moderación de Publicaciones
    Route::middleware('block.universidad')->prefix('posts')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminPostController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\AdminPostController::class, 'show']);
        Route::post('/{id}/hide', [\App\Http\Controllers\AdminPostController::class, 'hide']);
        Route::post('/{id}/restore', [\App\Http\Controllers\AdminPostController::class, 'restore']);
        Route::delete('/{id}', [\App\Http\Controllers\AdminPostController::class, 'destroy']);
    });

    // Modulo 3: Moderación de Comentarios
    Route::middleware('block.universidad')->prefix('comments')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminCommentController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\AdminCommentController::class, 'show']);
        Route::post('/{id}/restore', [\App\Http\Controllers\AdminCommentController::class, 'restore']);
        Route::delete('/{id}', [\App\Http\Controllers\AdminCommentController::class, 'destroy']);
    });

    // Modulo 4: Moderación de Chat Global
    Route::middleware('block.universidad')->prefix('global-chat')->group(function () {
        Route::get('/', [\App\Http\Controllers\AdminGlobalChatController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\AdminGlobalChatController::class, 'show']);
        Route::post('/{id}/restore', [\App\Http\Controllers\AdminGlobalChatController::class, 'restore']);
        Route::delete('/{id}', [\App\Http\Controllers\AdminGlobalChatController::class, 'destroy']);
    });

    // C2: Gestión de permisos y categorías de Marketplace (accesible para UTC + RedUT admins)
    // DEBE IR ANTES del grupo con /{id} wildcard para evitar conflicto de rutas
    Route::prefix('marketplace')->group(function () {
        Route::get('/categorias', [\App\Http\Controllers\AdminMarketplaceController::class, 'categorias']);
        Route::post('/categorias/{id}/toggle-evento', [\App\Http\Controllers\AdminMarketplaceController::class, 'toggleEvento']);
        Route::get('/solicitudes', [\App\Http\Controllers\AdminMarketplaceController::class, 'solicitudes']);
        Route::put('/solicitudes/{id}/resolver', [\App\Http\Controllers\AdminMarketplaceController::class, 'resolverSolicitud']);
        Route::put('/solicitudes/{id}/revocar', [\App\Http\Controllers\AdminMarketplaceController::class, 'revocarPermiso']);
    });

    // Modulo 5: Moderación de Marketplace (accesible para admins RedUT y UTC)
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
        // Apelaciones — deben ir ANTES del wildcard /{id}/reactivate
        Route::get('/appeals', [\App\Http\Controllers\AdminSanctionController::class, 'listAppeals']);
        Route::post('/appeals/{id}/resolve', [\App\Http\Controllers\AdminSanctionController::class, 'resolveAppeal']);
        Route::post('/{id}/reactivate', [\App\Http\Controllers\AdminSanctionController::class, 'reactivate']);
    });

    // Modulo 9: Estadísticas Generales
    Route::prefix('stats')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboardStats']);
        Route::get('/real-time', [AdminController::class, 'realTimeStats']);
        Route::get('/export-pdf', [AdminController::class, 'exportPdfReport']);
    });

    // Modulo 10: Log de Actividad
    Route::middleware('block.universidad')->prefix('logs')->group(function () {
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
        // Route::post('/{eventId}/comments/{commentId}/reply', [App\Http\Controllers\CoordinatorEventController::class, 'replyComment']); // Moved to public
    });
    
    // Modulo 3: Gestión de Noticias y Anuncios
    Route::prefix('news')->group(function () {
        Route::get('/', [App\Http\Controllers\CoordinatorNewsController::class, 'index']);
        Route::post('/', [App\Http\Controllers\CoordinatorNewsController::class, 'store']);
        Route::put('/{id}', [App\Http\Controllers\CoordinatorNewsController::class, 'update']);
        Route::delete('/{id}', [App\Http\Controllers\CoordinatorNewsController::class, 'destroy']);
        // Route::post('/{newsId}/comments/{commentId}/reply', [App\Http\Controllers\CoordinatorNewsController::class, 'replyComment']); // Moved to public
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

    // Módulo: Mercado UT (CRUD de productos institucionales)
    Route::prefix('mercado-ut')->group(function () {
        Route::get('/',                                     [App\Http\Controllers\CoordinatorUTMarketController::class, 'index']);
        Route::post('/',                                    [App\Http\Controllers\CoordinatorUTMarketController::class, 'store']);
        Route::post('/{id}',                               [App\Http\Controllers\CoordinatorUTMarketController::class, 'update']);
        Route::delete('/{id}',                             [App\Http\Controllers\CoordinatorUTMarketController::class, 'destroy']);
        Route::get('/{id}/preguntas',                      [App\Http\Controllers\CoordinatorUTMarketController::class, 'getQuestions']);
        Route::post('/{id}/preguntas/{qId}/responder',     [App\Http\Controllers\CoordinatorUTMarketController::class, 'answerQuestion']);
    });
});

// Rutas Públicas (para Estudiantes/Todos)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('events', [App\Http\Controllers\CoordinatorEventController::class, 'index']);
    Route::post('events/{id}/increment-view', [App\Http\Controllers\CoordinatorEventController::class, 'incrementView']);
    Route::post('events/{id}/react', [App\Http\Controllers\CoordinatorEventController::class, 'react']);
    // Rutas para eventos
    Route::get('events/{id}/comments', [App\Http\Controllers\CoordinatorEventController::class, 'getComments']);
    Route::post('events/{id}/comments', [App\Http\Controllers\CoordinatorEventController::class, 'addComment']);
    Route::delete('events/{id}/comments/{commentId}', [App\Http\Controllers\CoordinatorEventController::class, 'deleteComment']);
    Route::post('events/{id}/comments/{commentId}/like', [App\Http\Controllers\CoordinatorEventController::class, 'likeComment']);
    Route::get('events/{id}/reactions', [App\Http\Controllers\CoordinatorEventController::class, 'getReactions']);
    Route::post('events/{id}/attend', [App\Http\Controllers\CoordinatorEventController::class, 'attend']);

    // Rutas para noticias
    Route::get('news', [App\Http\Controllers\CoordinatorNewsController::class, 'index']);
    Route::post('news/{id}/increment-view', [App\Http\Controllers\CoordinatorNewsController::class, 'incrementView']);
    Route::post('news/{id}/react', [App\Http\Controllers\CoordinatorNewsController::class, 'react']);
    Route::get('news/{id}/comments', [App\Http\Controllers\CoordinatorNewsController::class, 'getComments']);
    Route::post('news/{id}/comments', [App\Http\Controllers\CoordinatorNewsController::class, 'addComment']);
    Route::delete('news/{id}/comments/{commentId}', [App\Http\Controllers\CoordinatorNewsController::class, 'deleteComment']);
    Route::post('news/{id}/comments/{commentId}/like', [App\Http\Controllers\CoordinatorNewsController::class, 'likeComment']);
    Route::get('news/{id}/reactions', [App\Http\Controllers\CoordinatorNewsController::class, 'getReactions']);

    // Public replies for events and news
    Route::post('events/{id}/comments/{commentId}/replies', [App\Http\Controllers\CoordinatorEventController::class, 'replyComment']);
    Route::delete('events/{id}/comments/{commentId}/replies/{replyId}', [App\Http\Controllers\CoordinatorEventController::class, 'deleteReply']);
    Route::post('events/comments/replies/{replyId}/like', [App\Http\Controllers\CoordinatorEventController::class, 'likeReply']);

    Route::post('news/{id}/comments/{commentId}/replies', [App\Http\Controllers\CoordinatorNewsController::class, 'replyComment']);
    Route::delete('news/{id}/comments/{commentId}/replies/{replyId}', [App\Http\Controllers\CoordinatorNewsController::class, 'deleteReply']);
    Route::post('news/comments/replies/{replyId}/like', [App\Http\Controllers\CoordinatorNewsController::class, 'likeReply']);

    // Mercado UT — rutas para estudiantes (sólo lectura + preguntar)
    Route::get('mercado-ut/categorias',       [App\Http\Controllers\CoordinatorUTMarketController::class, 'getCategories']);
    Route::get('mercado-ut',                  [App\Http\Controllers\CoordinatorUTMarketController::class, 'publicIndex']);
    Route::get('mercado-ut/{id}',             [App\Http\Controllers\CoordinatorUTMarketController::class, 'publicShow']);
    Route::post('mercado-ut/{id}/preguntar',  [App\Http\Controllers\CoordinatorUTMarketController::class, 'askQuestion']);
});


// ==========================================================
// MODULOS DE SUPERADMIN (Rol 1)
// Hereda TODOS los módulos de Administrador (rol 1 ya pasa AdminMiddleware)
// ==========================================================
Route::middleware(['auth:sanctum', 'role:1'])->prefix('superadmin')->group(function () {

    // ----------------------------------------------------------
    // Módulo 1: Gestión de Coordinadores (RF-306 a RF-316)
    // ----------------------------------------------------------
    Route::prefix('coordinators')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'store']);
        Route::put('/{id}', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'update']);
        Route::post('/{id}/change-password', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'changePassword']);
        Route::post('/{id}/toggle-status', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'toggleStatus']);
        Route::get('/{id}/sessions', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'sessions']);           // RF-310
        Route::delete('/{id}/sessions', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'revokeSession']);   // RF-311
        Route::get('/{id}/stats', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'stats']);                 // RF-314
        Route::get('/{id}/activity-log', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'activityLog']);   // RF-315
        Route::get('/all-activity-logs', [\App\Http\Controllers\SuperAdminCoordinatorController::class, 'allActivityLogs']); // RF-316
    });

    // ---------------------------------------------------------- 
    // Módulo 2: Gestión de Administradores (RF-317 a RF-327)
    // ----------------------------------------------------------
    Route::prefix('admins')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdminAdminController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\SuperAdminAdminController::class, 'store']);
        Route::put('/{id}', [\App\Http\Controllers\SuperAdminAdminController::class, 'update']);
        Route::post('/{id}/change-password', [\App\Http\Controllers\SuperAdminAdminController::class, 'changePassword']);
        Route::post('/{id}/toggle-status', [\App\Http\Controllers\SuperAdminAdminController::class, 'toggleStatus']);
        Route::get('/sessions', [\App\Http\Controllers\SuperAdminAdminController::class, 'allSessions']);                    // RF-321
        Route::delete('/{id}/sessions', [\App\Http\Controllers\SuperAdminAdminController::class, 'revokeSession']);          // RF-322
        Route::get('/{id}/stats', [\App\Http\Controllers\SuperAdminAdminController::class, 'stats']);                        // RF-325
        Route::get('/{id}/activity-log', [\App\Http\Controllers\SuperAdminAdminController::class, 'activityLog']);           // RF-326
        Route::get('/all-activity-logs', [\App\Http\Controllers\SuperAdminAdminController::class, 'allActivityLogs']);       // RF-327
    });

    // ----------------------------------------------------------
    // Módulo 3: Respaldos y Mantenimiento (RF-328 a RF-332)
    // ----------------------------------------------------------
    Route::prefix('maintenance')->group(function () {
        Route::get('/storage', [\App\Http\Controllers\SuperAdminMaintenanceController::class, 'storageInfo']);       // RF-328, RF-329
        Route::get('/status', [\App\Http\Controllers\SuperAdminMaintenanceController::class, 'maintenanceStatus']); // Estado actual
        Route::post('/toggle', [\App\Http\Controllers\SuperAdminMaintenanceController::class, 'toggleMaintenance']); // RF-330, RF-331, RF-332
        Route::post('/clear-cache', [\App\Http\Controllers\SuperAdminMaintenanceController::class, 'clearCache']);   // Limpiar caché
    });

    // ----------------------------------------------------------
    // Módulo 4: Logs y Depuración (RF-333 a RF-338)
    // ----------------------------------------------------------
    Route::prefix('logs')->group(function () {
        Route::get('/errors', [\App\Http\Controllers\SuperAdminLogController::class, 'getErrorLogs']);          // RF-333, RF-336, RF-337
        Route::get('/security', [\App\Http\Controllers\SuperAdminLogController::class, 'getSecurityLogs']);     // RF-334
        Route::get('/failed-logins', [\App\Http\Controllers\SuperAdminLogController::class, 'getFailedLogins']); // RF-335
        Route::delete('/clean', [\App\Http\Controllers\SuperAdminLogController::class, 'cleanOldLogs']);         // RF-338
    });

    // ----------------------------------------------------------
    // Módulo 4 (complemento): Gestión de IPs Bloqueadas (RF-367)
    // ----------------------------------------------------------
    Route::prefix('blocked-ips')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdminIpController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\SuperAdminIpController::class, 'store']);
        Route::post('/{id}/unblock', [\App\Http\Controllers\SuperAdminIpController::class, 'unblock']);         // RF-367
        Route::get('/ip/{ip}/attempts', [\App\Http\Controllers\SuperAdminIpController::class, 'ipFailedAttempts']);
        Route::post('/cleanup-expired', [\App\Http\Controllers\SuperAdminIpController::class, 'cleanupExpired']);
    });

    // ----------------------------------------------------------
    // Módulo 5: Estadísticas Avanzadas (RF-339 a RF-347)
    // ----------------------------------------------------------
    Route::prefix('stats')->group(function () {
        Route::get('/advanced', [\App\Http\Controllers\SuperAdminStatsController::class, 'advancedStats']); // RF-339 a RF-347
    });

    // ----------------------------------------------------------
    // Módulo 6: Notificaciones (RF-348 a RF-361)
    // ----------------------------------------------------------
    Route::prefix('notifications')->group(function () {
        Route::post('/massive', [\App\Http\Controllers\SuperAdminNotificationController::class, 'sendMassive']);             // RF-357 a RF-360
        Route::get('/history', [\App\Http\Controllers\SuperAdminNotificationController::class, 'history']);                  // RF-361
        Route::get('/preferences', [\App\Http\Controllers\SuperAdminNotificationController::class, 'getPreferences']);       // RF-356
        Route::put('/preferences', [\App\Http\Controllers\SuperAdminNotificationController::class, 'updatePreferences']);    // RF-356
    });

    // ----------------------------------------------------------
    // Módulo 7: Perfil y Seguridad (RF-362 a RF-366)
    // ----------------------------------------------------------
    Route::prefix('profile')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdminProfileController::class, 'show']);                           // RF-362
        Route::put('/', [\App\Http\Controllers\SuperAdminProfileController::class, 'update']);                          // RF-363
        Route::post('/change-password', [\App\Http\Controllers\SuperAdminProfileController::class, 'changePassword']);  // RF-363
        Route::get('/my-sessions', [\App\Http\Controllers\SuperAdminProfileController::class, 'mySessions']);           // Listar mis sesiones
        Route::delete('/my-sessions', [\App\Http\Controllers\SuperAdminProfileController::class, 'revokeMyOtherSessions']); // RF-365
        Route::delete('/users/{userId}/sessions', [\App\Http\Controllers\SuperAdminProfileController::class, 'revokeUserSession']); // RF-366
    });

    // ----------------------------------------------------------
    // Módulo 8: Buzón de Quejas y Sugerencias
    // ----------------------------------------------------------
    Route::prefix('feedback')->group(function () {
        Route::get('/', [\App\Http\Controllers\FeedbackController::class, 'index']);
        Route::delete('/{id}', [\App\Http\Controllers\FeedbackController::class, 'destroy']);
    });
});
