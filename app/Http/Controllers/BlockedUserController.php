<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BlockedUserController extends Controller
{
    /**
     * Bloquea a un usuario (Eliminando también las conexiones de seguidores mutuos)
     */
    public function block(Request $request, $userId)
    {
        $currentUser = Auth::user();

        if ($currentUser->id == $userId) {
            return response()->json(['message' => 'No puedes bloquearte a ti mismo'], 400);
        }

        $userToBlock = User::find($userId);
        if (!$userToBlock) {
            return response()->json(['message' => 'Usuario no encontrado'], 404);
        }

        $exists = DB::table('blocked_users')
            ->where('user_id', $currentUser->id)
            ->where('blocked_user_id', $userId)
            ->exists();
            
        if ($exists) {
            return response()->json(['message' => 'El usuario ya está bloqueado'], 400);
        }

        DB::table('blocked_users')->insert([
            'user_id' => $currentUser->id,
            'blocked_user_id' => $userId,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Eliminar relación de seguidores mutuos en caso de existir
        DB::table('followers')
            ->where(function($q) use ($currentUser, $userId) {
                $q->where('follower_id', $currentUser->id)->where('followed_id', $userId);
            })
            ->orWhere(function($q) use ($currentUser, $userId) {
                $q->where('follower_id', $userId)->where('followed_id', $currentUser->id);
            })
            ->delete();

        return response()->json(['message' => 'Usuario bloqueado exitosamente']);
    }

    /**
     * Desbloquea a un usuario
     */
    public function unblock(Request $request, $userId)
    {
        $currentUser = Auth::user();

        $deleted = DB::table('blocked_users')
            ->where('user_id', $currentUser->id)
            ->where('blocked_user_id', $userId)
            ->delete();

        if (!$deleted) {
            return response()->json(['message' => 'El usuario no estaba bloqueado'], 400);
        }

        return response()->json(['message' => 'Usuario desbloqueado exitosamente']);
    }

    /**
     * Lista de usuarios bloqueados por el usuario en sesión
     */
    public function blockedList(Request $request)
    {
        $currentUser = Auth::user();
        
        $blockedIds = DB::table('blocked_users')
            ->where('user_id', $currentUser->id)
            ->pluck('blocked_user_id');
        
        $blockedUsers = User::whereIn('id', $blockedIds)
            ->with('profile')
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos,
                    'username' => $user->username,
                    'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                    'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
                ];
            });

        return response()->json(['users' => $blockedUsers]);
    }
}




