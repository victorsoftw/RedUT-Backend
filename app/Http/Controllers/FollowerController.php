<?php

namespace App\Http\Controllers;

use App\Models\Follower;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Events\UserGeneratedNotification;

class FollowerController extends Controller
{
    /**
     * Seguir a un usuario (SOLO ESTUDIANTES)
     */
    public function follow(Request $request, $userId)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes pueden seguir
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 403);
        }

        // VALIDACIÓN: Solo se puede seguir a estudiantes
        $userToFollow = User::where('id', $userId)
            ->where('rol_id', 4)
            ->where('estado', 'activo')
            ->first();

        if (!$userToFollow) {
            return response()->json([
                'message' => 'Usuario no encontrado o no disponible'
            ], 404);
        }

        // No puedes seguirte a ti mismo
        if ($currentUser->id == $userId) {
            return response()->json([
                'message' => 'No puedes seguirte a ti mismo'
            ], 400);
        }

        // Verificar si ya lo sigue
        $exists = Follower::where('follower_id', $currentUser->id)
            ->where('followed_id', $userId)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Ya sigues a este usuario'
            ], 400);
        }

        // Verificar si la cuenta es privada
        $userToFollow->load('settings');
        $isPrivate = $userToFollow->settings && $userToFollow->settings->private_account;
        $status = $isPrivate ? 'pending' : 'accepted';

        // Crear el seguimiento
        Follower::create([
            'follower_id' => $currentUser->id,
            'followed_id' => $userId,
            'status' => $status
        ]);

        if ($isPrivate) {
            // RF-074: Notificación de solicitud de seguimiento
            event(new UserGeneratedNotification(
                $userId, 
                'follow_request', 
                $currentUser->nombre . ' ' . $currentUser->apellidos . ' quiere seguirte.', 
                'user', 
                $currentUser->id, 
                ['username' => $currentUser->username] 
            ));

            return response()->json([
                'message' => 'Solicitud de seguimiento enviada',
                'following' => false,
                'pending' => true
            ], 200);
        }

        // RF-074: Disparar notificación de nuevo seguidor
        event(new UserGeneratedNotification(
            $userId, 
            'new_follower', 
            $currentUser->nombre . ' ' . $currentUser->apellidos . ' ha comenzado a seguirte.', 
            'user', 
            $currentUser->id, 
            ['username' => $currentUser->username] 
        ));

        // Verificar si ahora son amigos mutuos (RF-082)
        $isFollowedBy = Follower::where('follower_id', $userId)
            ->where('followed_id', $currentUser->id)
            ->exists();

        if ($isFollowedBy) {
            // Disparar a AMBOS sobre amistad desbloqueada
            event(new UserGeneratedNotification(
                $userId,
                'friendship_unlocked',
                'Tú y ' . $currentUser->nombre . ' ahora son amigos mutuos.',
                'user',
                $currentUser->id,
                ['username' => $currentUser->username]
            ));

            // Al notificarse a sí mismo es opcional o se muestra en un toast de app
            event(new UserGeneratedNotification(
                $currentUser->id,
                'friendship_unlocked',
                'Tú y ' . $userToFollow->nombre . ' ahora son amigos mutuos.',
                'user',
                $userId,
                ['username' => $userToFollow->username]
            ));
        }

        return response()->json([
            'message' => 'Usuario seguido correctamente',
            'following' => true,
            'pending' => false
        ], 200);
    }

    /**
     * Aceptar solicitud de seguimiento
     */
    public function acceptRequest(Request $request, $userId)
    {
        $currentUser = Auth::user();
        
        $follower = Follower::where('follower_id', $userId)
            ->where('followed_id', $currentUser->id)
            ->where('status', 'pending')
            ->first();
            
        if (!$follower) {
            return response()->json(['message' => 'Solicitud no encontrada'], 404);
        }
        
        $follower->update(['status' => 'accepted']);
        
        // Verificar amigos mutuos (RF-082)
        $isFollowedBy = Follower::where('follower_id', $currentUser->id)
            ->where('followed_id', $userId)
            ->where('status', 'accepted')
            ->exists();
            
        if ($isFollowedBy) {
            // Disparar a AMBOS sobre amistad desbloqueada
            event(new UserGeneratedNotification($userId, 'friendship_unlocked', 'Tú y ' . $currentUser->nombre . ' ahora son amigos mutuos.', 'user', $currentUser->id, []));
            event(new UserGeneratedNotification($currentUser->id, 'friendship_unlocked', 'Tú y un usuario ahora son amigos mutuos.', 'user', $userId, []));
        }
        
        return response()->json(['message' => 'Solicitud aceptada'], 200);
    }
    
    /**
     * Rechazar solicitud de seguimiento
     */
    public function rejectRequest(Request $request, $userId)
    {
        $currentUser = Auth::user();
        
        $deleted = Follower::where('follower_id', $userId)
            ->where('followed_id', $currentUser->id)
            ->where('status', 'pending')
            ->delete();
            
        return response()->json(['message' => 'Solicitud rechazada'], 200);
    }

    /**
     * Dejar de seguir (SOLO ESTUDIANTES)
     */
    public function unfollow(Request $request, $userId)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes pueden dejar de seguir
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 403);
        }

        $deleted = Follower::where('follower_id', $currentUser->id)
            ->where('followed_id', $userId)
            ->delete();

        if (!$deleted) {
            return response()->json([
                'message' => 'No sigues a este usuario'
            ], 400);
        }

        return response()->json([
            'message' => 'Dejaste de seguir al usuario',
            'following' => false
        ], 200);
    }

    /**
     * Eliminar un seguidor (Mi lista de seguidores)
     */
    public function removeFollower(Request $request, $userId)
    {
        $currentUser = Auth::user();

        $deleted = Follower::where('follower_id', $userId)
            ->where('followed_id', $currentUser->id)
            ->delete();

        if (!$deleted) {
            return response()->json([
                'message' => 'Este usuario no te sigue'
            ], 400);
        }

        return response()->json([
            'message' => 'Seguidor eliminado',
        ], 200);
    }

    /**
     * Obtener estado de seguimiento (SOLO ESTUDIANTES)
     */
    public function status(Request $request, $userId)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'following' => false,
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }

        $following = Follower::where('follower_id', $currentUser->id)
            ->where('followed_id', $userId)
            ->where('status', 'accepted')
            ->exists();

        $pending = Follower::where('follower_id', $currentUser->id)
            ->where('followed_id', $userId)
            ->where('status', 'pending')
            ->exists();

        return response()->json([
            'following' => $following,
            'pending' => $pending
        ], 200);
    }

    /**
     * Lista de usuarios que sigues (SOLO ESTUDIANTES)
     */
    public function following(Request $request, $userId = null)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'users' => [],
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }

        $targetUserId = $userId ?? $currentUser->id;

        // VALIDACIÓN: Solo estudiantes pueden ser consultados
        $targetUser = User::where('id', $targetUserId)
            ->where('rol_id', 4)
            ->first();

        if (!$targetUser) {
            return response()->json([
                'users' => [],
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        $following = $targetUser->following()
            ->where('estado', 'activo')
            ->where('rol_id', 4) // SOLO ESTUDIANTES
            ->where('followers.status', 'accepted') // SOLO ACEPTADOS
            ->with('profile')
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos,
                    'username' => $user->username,
                    'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                    'genero' => $user->profile->genero ?? null,
                    'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
                ];
            });

        return response()->json(['users' => $following], 200);
    }

    /**
     * Lista de seguidores (SOLO ESTUDIANTES)
     */
    public function followers(Request $request, $userId = null)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'users' => [],
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }

        $targetUserId = $userId ?? $currentUser->id;

        // VALIDACIÓN: Solo estudiantes pueden ser consultados
        $targetUser = User::where('id', $targetUserId)
            ->where('rol_id', 4)
            ->first();

        if (!$targetUser) {
            return response()->json([
                'users' => [],
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        $followers = $targetUser->followers()
            ->where('estado', 'activo')
            ->where('rol_id', 4) // SOLO ESTUDIANTES
            ->where('followers.status', 'accepted') // SOLO ACEPTADOS
            ->with('profile')
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos,
                    'username' => $user->username,
                    'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                    'genero' => $user->profile->genero ?? null,
                    'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
                ];
            });

        return response()->json(['users' => $followers], 200);
    }

    /**
     * Sugerencias de usuarios (SOLO ESTUDIANTES)
     *
     * filter=todo        → estudiantes de TODAS las universidades
     * filter=universidad → estudiantes de MI universidad (cualquier carrera)
     * filter=carrera     → mi universidad y MISMO grupo de carrera (TSU + Ing/Lic)
     * filter=otras       → (compatibilidad) mi universidad, otras carreras
     */
    public function suggestions(Request $request)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'suggestions' => [],
                'message' => 'Las sugerencias solo están disponibles para estudiantes'
            ], 200);
        }

        $limit  = (int) $request->input('limit', 5);
        $filter = $request->input('filter', 'carrera'); // 'todo' | 'universidad' | 'carrera' | 'otras'
        $miUni  = $currentUser->universidadActualId();

        // ─── Mapa completo TSU código → Ing/Lic código ───────────────────────
        // Espejo exacto del UserRegistrationService::$mapeoCarreras
        $mapeoCarreras = [
            'tidsm'         => 'idgs',
            'admin'         => 'lic_rrhh',
            'mercadotecnia' => 'lic_innovacion_mercado',
            'turismo'       => 'lic_desarrollo_turistico',
            'gastronomia'   => 'lic_gastronomia',
            'contaduria'    => 'lic_contaduria',
            'agro'          => 'ing_agrobio',
            'procesos'      => 'ing_procesos',
            'acuicultura'   => 'ing_acuicultura',
        ];
        // ─── Prefijo de carrera = los 2 primeros dígitos de la matrícula ─────
        // La matrícula se guarda sin "al": "05-023-0323" → "05" (Desarrollo de Software).
        // TSU e Ingeniería/Licenciatura de un mismo programa comparten prefijo.
        // Solo aplica al formato de la UTC; en otras universidades se agrupa por carrera (abajo).
        $miPrefijo = preg_match('/^(\d{2})-/', (string) $currentUser->matricula, $m) ? $m[1] : null;

        // Si no se puede obtener el prefijo, hacer fallback a la lógica antigua
        if (!$miPrefijo) {
            // Mapa inverso: Ing/Lic código → TSU código
            $mapeoInverso = array_flip($mapeoCarreras);

            $miCarrera = DB::table('carreras')->where('id', $currentUser->carrera_id)->first();
            $miCodigo = $miCarrera ? $miCarrera->codigo : null;

            if ($miCodigo && isset($mapeoCarreras[$miCodigo])) {
                $codigoTsu = $miCodigo;
                $codigoSuperior = $mapeoCarreras[$miCodigo];
            } elseif ($miCodigo && isset($mapeoInverso[$miCodigo])) {
                $codigoTsu = $mapeoInverso[$miCodigo];
                $codigoSuperior = $miCodigo;
            } else {
                $codigoTsu = $miCodigo;
                $codigoSuperior = null;
            }

            $codigosGrupo = array_filter([$codigoTsu, $codigoSuperior]);
            $carreraIdsGrupo = DB::table('carreras')->whereIn('codigo', $codigosGrupo)->pluck('id')->toArray();
            if (empty($carreraIdsGrupo)) {
                $carreraIdsGrupo = [$currentUser->carrera_id];
            }
        }

        // ─── IDs a excluir (yo mismo + usuarios que ya sigo + bloqueados) ────────────────
        $followingIds = DB::table('followers')
            ->where('follower_id', $currentUser->id)
            ->where('status', 'accepted')
            ->pluck('followed_id')
            ->toArray();

        $blockedIds = $currentUser->getBlockedUserIds();

        $excludeIds = array_unique(array_merge([$currentUser->id], $followingIds, $blockedIds));

        // ─── Construir query según filtro ────────────────────────────────────
        $query = User::query()
            ->whereNotIn('id', $excludeIds)
            ->where('rol_id', 4)
            ->where('estado', 'activo')
            ->whereNotNull('carrera_id')
            ->with(['carrera', 'profile', 'universidad'])
            ->inRandomOrder()
            ->limit($limit);

        if ($filter !== 'todo') {
            $query->deUniversidad($miUni);
        }

        if ($filter === 'todo') {
            $connectionLabel = null; // se pone por usuario (su universidad)
        } elseif ($filter === 'universidad') {
            $connectionLabel = 'Tu universidad';
        } elseif ($filter === 'otras') {
            if ($miPrefijo) {
                // Otras carreras: usuarios con prefijo distinto, excluyendo nulos o inválidos
                $query->where('matricula', 'like', '__-%')
                      ->whereRaw('LEFT(matricula, 2) != ?', [$miPrefijo]);
            } else {
                $query->whereNotIn('carrera_id', $carreraIdsGrupo ?? []);
            }
            $connectionLabel = 'Otra carrera';
        } else {
            if ($miPrefijo) {
                // Mi carrera: usuarios con el mismo prefijo
                $query->whereRaw('LEFT(matricula, 2) = ?', [$miPrefijo]);
            } else {
                $query->whereIn('carrera_id', $carreraIdsGrupo ?? []);
            }
            $connectionLabel = 'Misma carrera';
        }

        $suggestions = $query->get();

        // Double-check de seguridad
        $suggestions = $suggestions->filter(fn($u) => $u->rol_id === 4);

        $result = $suggestions->map(function ($user) use ($connectionLabel, $miUni) {
            $label = $connectionLabel
                ?? ($user->universidadActualId() === $miUni ? 'Tu universidad' : ($user->universidad->nombre_corto ?? 'Otra universidad'));
            return [
                'id'          => $user->id,
                'nombre'      => $user->nombre,
                'apellidos'   => $user->apellidos,
                'username'    => $user->username,
                'foto'        => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                'carrera'     => $user->carrera->nombre ?? 'Sin carrera',
                'genero'      => $user->profile->genero ?? null,
                'connection'  => $label,
                'universidad' => $user->universidad->nombre_corto ?? null,
                'show_name'   => $user->profile ? (bool) $user->profile->show_name : true,
            ];
        })->values();

        return response()->json([
            'suggestions' => $result,
            'total'       => $result->count()
        ], 200);
    }

    /**
     * Lista de amigos (seguimiento mutuo) (SOLO ESTUDIANTES)
     */
    public function friends(Request $request, $userId = null)
    {
        $currentUser = Auth::user();

        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'users' => [],
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }

        $targetUserId = $userId ?? $currentUser->id;

        $targetUser = User::where('id', $targetUserId)->where('rol_id', 4)->first();

        if (!$targetUser) {
            return response()->json(['users' => [], 'message' => 'Usuario no encontrado'], 404);
        }

        $followingIds = DB::table('followers')->where('follower_id', $targetUserId)->where('status', 'accepted')->pluck('followed_id')->toArray();
        $followersIds = DB::table('followers')->where('followed_id', $targetUserId)->where('status', 'accepted')->pluck('follower_id')->toArray();
        
        $friendIds = array_intersect($followingIds, $followersIds);

        $friends = User::whereIn('id', $friendIds)
            ->where('estado', 'activo')
            ->where('rol_id', 4)
            ->with('profile')
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos,
                    'username' => $user->username,
                    'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                    'genero' => $user->profile->genero ?? null,
                    'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
                ];
            });

        return response()->json(['users' => $friends], 200);
    }

    /**
     * Estado de amistad (SOLO ESTUDIANTES)
     */
    public function friendStatus(Request $request, $userId)
    {
        $currentUser = Auth::user();

        if ($currentUser->rol_id !== 4) {
            return response()->json(['is_friend' => false], 200);
        }

        $isFollowing = Follower::where('follower_id', $currentUser->id)->where('followed_id', $userId)->where('status', 'accepted')->exists();
        $isFollowed = Follower::where('follower_id', $userId)->where('followed_id', $currentUser->id)->where('status', 'accepted')->exists();

        return response()->json([
            'is_friend' => $isFollowing && $isFollowed,
            'is_following' => $isFollowing,
            'is_followed' => $isFollowed
        ], 200);
    }
}




