<?php

namespace App\Http\Controllers;

use App\Models\Follower;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FollowerController extends Controller
{
    /**
     * Seguir a un usuario (SOLO ESTUDIANTES)
     */
    public function follow(Request $request, $userId)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes pueden seguir
        if ($currentUser->rol_id !== 3) {
            return response()->json([
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 403);
        }

        // VALIDACIÓN: Solo se puede seguir a estudiantes
        $userToFollow = User::where('id', $userId)
            ->where('rol_id', 3)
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

        // Crear el seguimiento
        Follower::create([
            'follower_id' => $currentUser->id,
            'followed_id' => $userId
        ]);

        return response()->json([
            'message' => 'Usuario seguido correctamente',
            'following' => true
        ], 200);
    }

    /**
     * Dejar de seguir (SOLO ESTUDIANTES)
     */
    public function unfollow(Request $request, $userId)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes pueden dejar de seguir
        if ($currentUser->rol_id !== 3) {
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
     * Obtener estado de seguimiento (SOLO ESTUDIANTES)
     */
    public function status(Request $request, $userId)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes
        if ($currentUser->rol_id !== 3) {
            return response()->json([
                'following' => false,
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }

        $following = Follower::where('follower_id', $currentUser->id)
            ->where('followed_id', $userId)
            ->exists();

        return response()->json([
            'following' => $following
        ], 200);
    }

    /**
     * Lista de usuarios que sigues (SOLO ESTUDIANTES)
     */
    public function following(Request $request, $userId = null)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes
        if ($currentUser->rol_id !== 3) {
            return response()->json([
                'users' => [],
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }

        $targetUserId = $userId ?? $currentUser->id;

        // VALIDACIÓN: Solo estudiantes pueden ser consultados
        $targetUser = User::where('id', $targetUserId)
            ->where('rol_id', 3)
            ->first();

        if (!$targetUser) {
            return response()->json([
                'users' => [],
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        $following = $targetUser->following()
            ->where('estado', 'activo')
            ->where('rol_id', 3) // SOLO ESTUDIANTES
            ->with('profile')
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos,
                    'username' => $user->username,
                    'foto' => $user->foto ? asset('storage/' . $user->foto) : null,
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
        if ($currentUser->rol_id !== 3) {
            return response()->json([
                'users' => [],
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }

        $targetUserId = $userId ?? $currentUser->id;

        // VALIDACIÓN: Solo estudiantes pueden ser consultados
        $targetUser = User::where('id', $targetUserId)
            ->where('rol_id', 3)
            ->first();

        if (!$targetUser) {
            return response()->json([
                'users' => [],
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        $followers = $targetUser->followers()
            ->where('estado', 'activo')
            ->where('rol_id', 3) // SOLO ESTUDIANTES
            ->with('profile')
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos,
                    'username' => $user->username,
                    'foto' => $user->foto ? asset('storage/' . $user->foto) : null,
                    'genero' => $user->profile->genero ?? null,
                    'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
                ];
            });

        return response()->json(['users' => $followers], 200);
    }

    /**
     * Sugerencias de usuarios (SOLO ESTUDIANTES)
     */
    public function suggestions(Request $request)
    {
        $currentUser = Auth::user();

        // VALIDACIÓN: Solo estudiantes
        if ($currentUser->rol_id !== 3) {
            return response()->json([
                'suggestions' => [],
                'message' => 'Las sugerencias solo están disponibles para estudiantes'
            ], 200);
        }

        $limit = $request->input('limit', 5);

        // Obtener IDs que ya sigue
        $followingIds = DB::table('followers')
            ->where('follower_id', $currentUser->id)
            ->pluck('followed_id')
            ->toArray();

        $excludeIds = array_merge([$currentUser->id], $followingIds);

        // SUGERENCIAS ULTRA ESTRICTAS
        $suggestions = User::query()
            ->whereNotIn('id', $excludeIds)
            ->where('rol_id', 3) // SOLO ESTUDIANTES
            ->where('estado', 'activo')
            ->whereNotNull('carrera_id')
            ->where('carrera_id', $currentUser->carrera_id)
            ->with(['carrera', 'profile'])
            ->inRandomOrder()
            ->limit($limit)
            ->get();

        // Double-check
        $suggestions = $suggestions->filter(function($user) {
            return $user->rol_id === 3;
        });

        $result = $suggestions->map(function($user) {
            return [
                'id' => $user->id,
                'nombre' => $user->nombre,
                'apellidos' => $user->apellidos,
                'username' => $user->username,
                'foto' => $user->foto ? asset('storage/' . $user->foto) : null,
                'carrera' => $user->carrera->nombre ?? 'Sin carrera',
                'genero' => $user->profile->genero ?? null,
                'connection' => 'Misma carrera',
                'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
            ];
        })->values();

        return response()->json([
            'suggestions' => $result,
            'total' => $result->count()
        ], 200);
    }
}