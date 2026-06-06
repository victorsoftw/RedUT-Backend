<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

        // VALIDACIÓN: Solo estudiantes pueden buscar
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'users' => [],
                'message' => 'La búsqueda solo está disponible para estudiantes'
            ], 200);
        }

        $users = User::where('id', '!=', $currentUser->id)
            ->where('estado', 'activo')
            ->where('rol_id', 4) // SOLO ESTUDIANTES
            ->whereNotNull('carrera_id') // QUE TENGAN CARRERA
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
                    'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                    'carrera' => $user->carrera->nombre ?? 'Sin carrera',
                    'genero' => $user->profile->genero ?? null,
                    'show_name' => $user->profile ? (bool)$user->profile->show_name : true, // AGREGAR ESTA LÍNEA
                ];
            });

        return response()->json(['users' => $users], 200);
    }

    /**
     * Obtener sugerencias de usuarios (SOLO ESTUDIANTES)
     */
    public function suggestions(Request $request)
    {
        $currentUser = Auth::user();
        
        // VALIDACIÓN: Solo estudiantes pueden ver sugerencias
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'suggestions' => [],
                'message' => 'Las sugerencias solo están disponibles para estudiantes'
            ], 200);
        }
        
        $limit = $request->input('limit', 5);
        $filter = $request->input('filter', 'carrera'); // 'carrera' o 'todos'
        
        // Obtener IDs de usuarios que ya sigue
        $followingIds = DB::table('followers')
            ->where('follower_id', $currentUser->id)
            ->pluck('followed_id')
            ->toArray();
        
        // IDs a excluir: tu ID + los que sigues
        $excludeIds = array_merge([$currentUser->id], $followingIds);
        
        // QUERY CON FILTROS
        $query = User::query()
            ->whereNotIn('id', $excludeIds)
            ->where('rol_id', 4) // SOLO ESTUDIANTES (NO 1, NO 2)
            ->where('estado', 'activo')
            ->whereNotNull('carrera_id'); // QUE TENGAN CARRERA

        // Obtener el nombre base de la carrera del usuario actual
        $baseCareerName = '';
        if ($currentUser->carrera) {
            $baseCareerName = preg_replace('/^(Técnico Superior Universitario en|Ingeniería en|Licenciatura en)\s+/ui', '', $currentUser->carrera->nombre);
            $baseCareerName = trim($baseCareerName);
        }

        if ($filter === 'carrera' && $baseCareerName !== '') {
            $query->whereHas('carrera', function($q) use ($baseCareerName) {
                $q->where('nombre', 'like', "%$baseCareerName%");
            });
        } else if ($filter === 'otras' && $baseCareerName !== '') {
            $query->whereHas('carrera', function($q) use ($baseCareerName) {
                $q->where('nombre', 'not like', "%$baseCareerName%");
            });
        }

        $suggestions = $query->with(['carrera', 'profile'])
            ->inRandomOrder()
            ->limit($limit)
            ->get();
        
        // VERIFICACIÓN ADICIONAL (por si acaso)
        $suggestions = $suggestions->filter(function($user) {
            return $user->rol_id === 4; // Double-check
        });
        
        $result = $suggestions->map(function($user) use ($currentUser, $baseCareerName) {
            $userBaseCareer = '';
            if ($user->carrera) {
                $userBaseCareer = preg_replace('/^(Técnico Superior Universitario en|Ingeniería en|Licenciatura en)\s+/ui', '', $user->carrera->nombre);
                $userBaseCareer = trim($userBaseCareer);
            }
            
            $isSameCareer = ($baseCareerName !== '' && $userBaseCareer === $baseCareerName);

            return [
                'id' => $user->id,
                'nombre' => $user->nombre,
                'apellidos' => $user->apellidos,
                'username' => $user->username,
                'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                'carrera' => $user->carrera->nombre ?? 'Sin carrera',
                'genero' => $user->profile->genero ?? null,
                'connection' => $isSameCareer ? 'Misma carrera' : 'Otra carrera',
                'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
            ];
        })->values();
        
        return response()->json([
            'suggestions' => $result,
            'total' => $result->count(),
            'message' => $result->count() === 0 ? 'No hay sugerencias disponibles por ahora' : null
        ], 200);
    }

    /**
     * Obtener seguidores de un usuario (SOLO ESTUDIANTES)
     */
    public function getFollowers($userId)
    {
        $currentUser = Auth::user();
        
        // VALIDACIÓN: Solo estudiantes pueden ver seguidores
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'users' => [],
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }
        
        $user = User::where('id', $userId)
            ->where('rol_id', 4) // Solo si el usuario es estudiante
            ->firstOrFail();
        
        $followers = $user->followers()
            ->where('estado', 'activo')
            ->where('rol_id', 4) // SOLO ESTUDIANTES
            ->with('profile')
            ->get()
            ->map(function($follower) {
                return [
                    'id' => $follower->id,
                    'nombre' => $follower->nombre,
                    'apellidos' => $follower->apellidos,
                    'username' => $follower->username,
                    'foto' => $follower->foto ? config('app.url') . '/media/file?path=' . $follower->foto : null,
                    'genero' => $follower->profile->genero ?? null,
                    'show_name' => $follower->profile ? (bool)$follower->profile->show_name : true, // AGREGAR ESTA LÍNEA
                ];
            });

        return response()->json(['users' => $followers], 200);
    }

    /**
     * Obtener usuarios que sigue (SOLO ESTUDIANTES)
     */
    public function getFollowing($userId)
    {
        $currentUser = Auth::user();
        
        // VALIDACIÓN: Solo estudiantes pueden ver siguiendo
        if ($currentUser->rol_id !== 4) {
            return response()->json([
                'users' => [],
                'message' => 'Esta función solo está disponible para estudiantes'
            ], 200);
        }
        
        $user = User::where('id', $userId)
            ->where('rol_id', 4) // Solo si el usuario es estudiante
            ->firstOrFail();
        
        $following = $user->following()
            ->where('estado', 'activo')
            ->where('rol_id', 4) // SOLO ESTUDIANTES
            ->with('profile')
            ->get()
            ->map(function($followed) {
                return [
                    'id' => $followed->id,
                    'nombre' => $followed->nombre,
                    'apellidos' => $followed->apellidos,
                    'username' => $followed->username,
                    'foto' => $followed->foto ? config('app.url') . '/media/file?path=' . $followed->foto : null,
                    'genero' => $followed->profile->genero ?? null,
                    'show_name' => $followed->profile ? (bool)$followed->profile->show_name : true, // AGREGAR ESTA LÍNEA
                ];
            });

        return response()->json(['users' => $following], 200);
    }

    // Agregar este método al final de UserController.php (antes del cierre de clase)

/**
 * Obtener publicaciones de un usuario
 */
public function posts($userId)
{
    $currentUser = Auth::user();

    if ($currentUser->rol_id !== 4) {
        return response()->json(['posts' => []], 403);
    }

    $posts = \App\Models\Post::where('user_id', $userId)
        ->with(['user.carrera', 'images'])
        ->withCount('likes')
        ->orderBy('created_at', 'desc')
        ->get();

    $postIds = $posts->pluck('id');
    
    $userLikes = DB::table('likes')
        ->where('user_id', $currentUser->id)
        ->whereIn('post_id', $postIds)
        ->pluck('post_id')
        ->toArray();
    
    $userReactions = DB::table('reactions')
        ->where('user_id', $currentUser->id)
        ->whereIn('post_id', $postIds)
        ->get()
        ->keyBy('post_id');
    
    $commentsCount = DB::table('comments')
        ->select('post_id', DB::raw('COUNT(*) as total'))
        ->whereIn('post_id', $postIds)
        ->groupBy('post_id')
        ->pluck('total', 'post_id');
        
    $repliesCount = DB::table('comment_replies')
        ->select('comments.post_id', DB::raw('COUNT(*) as total'))
        ->join('comments', 'comment_replies.comment_id', '=', 'comments.id')
        ->whereIn('comments.post_id', $postIds)
        ->groupBy('comments.post_id')
        ->pluck('total', 'post_id');
    
    $reactionStats = DB::table('reactions')
        ->select('post_id', 'emoji', DB::raw('COUNT(*) as count'))
        ->whereIn('post_id', $postIds)
        ->groupBy('post_id', 'emoji')
        ->get()
        ->groupBy('post_id');

    $baseUrl = config('app.url');

    $formatted = $posts->map(function($post) use ($currentUser, $userLikes, $userReactions, $commentsCount, $repliesCount, $reactionStats, $baseUrl) {
        $totalComments = ($commentsCount[$post->id] ?? 0) + ($repliesCount[$post->id] ?? 0);
        
        $reactions = [];
        $reactionsTotal = 0;
        if (isset($reactionStats[$post->id])) {
            foreach ($reactionStats[$post->id] as $stat) {
                $reactions[$stat->emoji] = $stat->count;
                $reactionsTotal += $stat->count;
            }
        }
        
        return [
            'id' => $post->id,
            'texto' => $post->texto,
            'created_at' => $post->created_at->diffForHumans(),
            'created_at_full' => $post->created_at->format('d/m/Y H:i'),
            'likes_count' => $post->likes_count,
            'comments_count' => $totalComments,
            'user_liked' => in_array($post->id, $userLikes),
            'user_reaction' => $userReactions[$post->id]->emoji ?? null,
            'reactions' => $reactions,
            'reactions_total' => $reactionsTotal,
            'images' => $post->images->filter(fn($i) => $i->imagen_url)->map(fn($i) => [
                'id' => $i->id,
                'url' => $baseUrl . '/media/file?path=' . $i->imagen_url
            ])->values()->toArray(),
            'author' => [
                'id' => $post->user->id,
                'nombre' => $post->user->nombre,
                'apellidos' => $post->user->apellidos ?? '',
                'username' => $post->user->username,
                'foto' => $post->user->foto ? $baseUrl . '/media/file?path=' . $post->user->foto : null,
                'carrera' => $post->user->carrera->nombre ?? 'Sin carrera',
                'show_name' => $post->user->profile ? (bool)$post->user->profile->show_name : true, // AGREGAR ESTA LÍNEA
            ],
            'can_edit' => $post->user_id === $currentUser->id,
            'can_delete' => $post->user_id === $currentUser->id,
        ];
    });

    return response()->json(['posts' => $formatted], 200);
}
}




