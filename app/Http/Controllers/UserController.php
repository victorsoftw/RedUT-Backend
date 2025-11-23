<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    /**
     * Buscar usuarios (SOLO ESTUDIANTES - rol_id = 3)
     */
    public function search(Request $request)
    {
        $query = $request->input('q', '');
        
        if (empty($query)) {
            return response()->json(['users' => []], 200);
        }

        $currentUser = Auth::user();

        $users = User::where('id', '!=', $currentUser->id)
            ->where('estado', 'activo')
            ->where('rol_id', 3) // SOLO ESTUDIANTES
            ->where(function($q) use ($query) {
                $q->where('nombre', 'LIKE', "%{$query}%")
                  ->orWhere('apellidos', 'LIKE', "%{$query}%")
                  ->orWhere('username', 'LIKE', "%{$query}%")
                  ->orWhere('email', 'LIKE', "%{$query}%")
                  ->orWhere('matricula', 'LIKE', "%{$query}%");
            })
            ->with(['carrera', 'profile'])
            ->limit(10)
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos,
                    'username' => $user->username,
                    'email' => $user->email,
                    'matricula' => $user->matricula,
                    'foto' => $user->foto ? asset('storage/' . $user->foto) : null,
                    'carrera' => $user->carrera->nombre ?? 'Sin carrera',
                    'genero' => $user->profile->genero ?? null,
                ];
            });

        return response()->json(['users' => $users], 200);
    }

    /**
     * Obtener sugerencias de usuarios (SOLO ESTUDIANTES)
     */
    public function suggestions(Request $request)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        $limit = $request->input('limit', 5);

        // Obtener IDs de usuarios que ya sigue
        $followingIds = $currentUser->following()->pluck('followed_id')->toArray();
        
        // Excluir el usuario actual y los que ya sigue
        $excludeIds = array_merge([$currentUser->id], $followingIds);

        Log::info('🔍 Buscando sugerencias', [
            'current_user_id' => $currentUser->id,
            'exclude_ids' => $excludeIds,
            'carrera_id' => $currentUser->carrera_id,
        ]);

        // FIX: Buscar usuarios con prioridad, pero sin fallar si hay NULLs
        $suggestions = User::whereNotIn('id', $excludeIds)
            ->where('estado', 'activo')
            ->where('rol_id', 3)
            ->where(function($q) use ($currentUser) {
                // Si tiene carrera, buscar por carrera (más específico)
                if ($currentUser->carrera_id) {
                    $q->where('carrera_id', $currentUser->carrera_id);
                }
                // Si tiene dirección, buscar por dirección
                if ($currentUser->direccion_academica_id) {
                    $q->orWhere('direccion_academica_id', $currentUser->direccion_academica_id);
                }
                // Si tiene universidad, buscar por universidad
                if ($currentUser->universidad_id) {
                    $q->orWhere('universidad_id', $currentUser->universidad_id);
                }
                
                // FALLBACK: Si no tiene ninguno de estos, buscar CUALQUIER estudiante
                if (!$currentUser->carrera_id && !$currentUser->direccion_academica_id && !$currentUser->universidad_id) {
                    $q->whereRaw('1 = 1'); // Siempre true
                }
            })
            ->with(['carrera', 'universidad', 'direccionAcademica', 'profile'])
            ->inRandomOrder()
            ->limit($limit * 2) // Buscar el doble por si alguno no tiene datos completos
            ->get();

        Log::info('✅ Sugerencias encontradas (con coincidencias)', [
            'count' => $suggestions->count()
        ]);

        // Si aún no hay sugerencias, buscar CUALQUIER estudiante disponible
        if ($suggestions->isEmpty()) {
            Log::warning('⚠️ Sin coincidencias, buscando cualquier estudiante');
            
            $suggestions = User::whereNotIn('id', $excludeIds)
                ->where('estado', 'activo')
                ->where('rol_id', 3)
                ->with(['carrera', 'universidad', 'direccionAcademica', 'profile'])
                ->inRandomOrder()
                ->limit($limit)
                ->get();
            
            Log::info('✅ Estudiantes aleatorios encontrados', [
                'count' => $suggestions->count()
            ]);
        }

        $result = $suggestions->take($limit)->map(function($user) use ($currentUser) {
            return [
                'id' => $user->id,
                'nombre' => $user->nombre,
                'apellidos' => $user->apellidos,
                'username' => $user->username,
                'foto' => $user->foto ? asset('storage/' . $user->foto) : null,
                'carrera' => $user->carrera->nombre ?? 'Sin carrera',
                'universidad' => $user->universidad->nombre ?? 'Sin universidad',
                'direccion' => $user->direccionAcademica->nombre ?? null,
                'genero' => $user->profile->genero ?? null,
                'connection' => $this->getConnectionReason($user, $currentUser),
                'rol_id' => $user->rol_id,
            ];
        });

        Log::info('📤 Enviando sugerencias al frontend', [
            'count' => $result->count()
        ]);

        return response()->json(['suggestions' => $result], 200);
    }

    /**
     * Determinar la razón de la conexión sugerida
     */
    private function getConnectionReason($user, $currentUser)
    {
        if ($user->carrera_id && $user->carrera_id === $currentUser->carrera_id) {
            return 'Misma carrera';
        }
        
        if ($user->direccion_academica_id && $user->direccion_academica_id === $currentUser->direccion_academica_id) {
            return 'Misma dirección académica';
        }
        
        if ($user->universidad_id && $user->universidad_id === $currentUser->universidad_id) {
            return 'Misma universidad';
        }
        
        return 'Estudiante de UT de la Costa';
    }

    /**
     * Obtener seguidores de un usuario
     */
    public function getFollowers($userId)
    {
        $user = User::findOrFail($userId);
        
        $followers = $user->followers()
            ->where('estado', 'activo')
            ->where('rol_id', 3)
            ->with('profile')
            ->get()
            ->map(function($follower) {
                return [
                    'id' => $follower->id,
                    'nombre' => $follower->nombre,
                    'apellidos' => $follower->apellidos,
                    'username' => $follower->username,
                    'foto' => $follower->foto ? asset('storage/' . $follower->foto) : null,
                    'genero' => $follower->profile->genero ?? null,
                ];
            });

        return response()->json(['users' => $followers], 200);
    }

    /**
     * Obtener usuarios que sigue
     */
    public function getFollowing($userId)
    {
        $user = User::findOrFail($userId);
        
        $following = $user->following()
            ->where('estado', 'activo')
            ->where('rol_id', 3)
            ->with('profile')
            ->get()
            ->map(function($followed) {
                return [
                    'id' => $followed->id,
                    'nombre' => $followed->nombre,
                    'apellidos' => $followed->apellidos,
                    'username' => $followed->username,
                    'foto' => $followed->foto ? asset('storage/' . $followed->foto) : null,
                    'genero' => $followed->profile->genero ?? null,
                ];
            });

        return response()->json(['users' => $following], 200);
    }
}