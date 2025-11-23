<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FollowerController extends Controller
{
    /**
     * Seguir a un usuario
     */
    public function follow($userId)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        // No puede seguirse a sí mismo
        if ($currentUser->id == $userId) {
            return response()->json([
                'message' => 'No puedes seguirte a ti mismo'
            ], 400);
        }

        $userToFollow = User::findOrFail($userId);

        // Verificar si ya lo sigue
        if ($currentUser->isFollowing($userId)) {
            return response()->json([
                'message' => 'Ya sigues a este usuario',
                'is_following' => true,
            ], 400);
        }

        // Seguir
        $currentUser->follow($userId);

        return response()->json([
            'message' => 'Ahora sigues a ' . $userToFollow->nombre,
            'is_following' => true,
            'followers_count' => $userToFollow->followersCount(),
        ]);
    }

    /**
     * Dejar de seguir a un usuario
     */
    public function unfollow($userId)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        
        $userToUnfollow = User::findOrFail($userId);

        // Verificar si no lo sigue
        if (!$currentUser->isFollowing($userId)) {
            return response()->json([
                'message' => 'No sigues a este usuario',
                'is_following' => false,
            ], 400);
        }

        // Dejar de seguir
        $currentUser->unfollow($userId);

        return response()->json([
            'message' => 'Dejaste de seguir a ' . $userToUnfollow->nombre,
            'is_following' => false,
            'followers_count' => $userToUnfollow->followersCount(),
        ]);
    }

    /**
     * Obtener lista de usuarios que sigo
     */
    public function following($userId = null)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        $targetUserId = $userId ?? $currentUser->id;
        
        $user = User::findOrFail($targetUserId);

        $following = $user->following()
            ->select('users.id', 'users.nombre', 'users.username', 'users.foto', 'users.carrera_id')
            ->with('carrera:id,nombre')
            ->get();

        $following = $following->map(function ($followedUser) use ($currentUser) {
            return [
                'id' => $followedUser->id,
                'nombre' => $followedUser->nombre,
                'username' => $followedUser->username,
                'foto' => $followedUser->foto ? asset('storage/' . $followedUser->foto) : null,
                'carrera' => $followedUser->carrera->nombre ?? 'Sin carrera',
                'is_following' => $currentUser->isFollowing($followedUser->id),
            ];
        });

        return response()->json([
            'following' => $following,
            'count' => $following->count(),
        ]);
    }

    /**
     * Obtener lista de seguidores
     */
    public function followers($userId = null)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        $targetUserId = $userId ?? $currentUser->id;
        
        $user = User::findOrFail($targetUserId);

        $followers = $user->followers()
            ->select('users.id', 'users.nombre', 'users.username', 'users.foto', 'users.carrera_id')
            ->with('carrera:id,nombre')
            ->get();

        $followers = $followers->map(function ($follower) use ($currentUser) {
            return [
                'id' => $follower->id,
                'nombre' => $follower->nombre,
                'username' => $follower->username,
                'foto' => $follower->foto ? asset('storage/' . $follower->foto) : null,
                'carrera' => $follower->carrera->nombre ?? 'Sin carrera',
                'is_following' => $currentUser->isFollowing($follower->id),
                'follows_me' => $follower->isFollowing($currentUser->id),
            ];
        });

        return response()->json([
            'followers' => $followers,
            'count' => $followers->count(),
        ]);
    }

    /**
     * Obtener sugerencias de usuarios para seguir
     * (usuarios de la misma carrera que no sigues)
     */
    public function suggestions()
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        // Usuarios de la misma carrera que no sigue
        $suggestions = User::where('carrera_id', $currentUser->carrera_id)
            ->where('id', '!=', $currentUser->id)
            ->whereNotIn('id', function($query) use ($currentUser) {
                $query->select('followed_id')
                    ->from('followers')
                    ->where('follower_id', $currentUser->id);
            })
            ->select('id', 'nombre', 'username', 'foto', 'carrera_id')
            ->with('carrera:id,nombre')
            ->limit(10)
            ->inRandomOrder()
            ->get();

        $suggestions = $suggestions->map(function ($user) {
            return [
                'id' => $user->id,
                'nombre' => $user->nombre,
                'username' => $user->username,
                'foto' => $user->foto ? asset('storage/' . $user->foto) : null,
                'carrera' => $user->carrera->nombre ?? 'Sin carrera',
                'mutual_friends_count' => 0, // TODO: calcular amigos en común
            ];
        });

        return response()->json([
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * Verificar estado de seguimiento con un usuario
     */
    public function status($userId)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        
        $targetUser = User::findOrFail($userId);

        return response()->json([
            'is_following' => $currentUser->isFollowing($userId),
            'follows_me' => $currentUser->isFollowedBy($userId),
            'followers_count' => $targetUser->followersCount(),
            'following_count' => $targetUser->followingCount(),
        ]);
    }
}
