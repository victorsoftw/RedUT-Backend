<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\ContentFilterService;
use App\Models\PostImage;
use App\Models\Like;
use App\Models\Reaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        if ($user->rol_id !== 4) {
            return response()->json(['data' => [], 'current_page' => 1, 'last_page' => 1, 'total' => 0], 200);
        }

        $filter = $request->input('filter', 'todos');
        $perPage = $request->input('per_page', 10);

        $blockedIds = $user->getBlockedUserIds();

        $query = Post::with(['user.carrera', 'images'])
            ->withCount('likes')
            ->where('posts.estado', 'activo') // las ocultas por moderación no se muestran
            ->whereHas('user', fn($q) => $q->where('rol_id', 4)->where('estado', 'activo'))
            ->whereNotIn('user_id', $blockedIds);

        if ($filter === 'siguiendo') {
            $followingIds = DB::table('followers')->where('follower_id', $user->id)->pluck('followed_id')->toArray();
            if (empty($followingIds)) {
                return response()->json(['data' => [], 'current_page' => 1, 'last_page' => 1, 'total' => 0], 200);
            }
            $query->whereIn('user_id', $followingIds);
        } elseif ($filter === 'mi_carrera') {
            $query->whereHas('user', fn($q) => $q->where('carrera_id', $user->carrera_id));
        }

        $posts = $query->orderBy('created_at', 'desc')->paginate($perPage);

        $postIds = $posts->pluck('id');
        
        $userLikes = Like::where('user_id', $user->id)->whereIn('post_id', $postIds)->pluck('post_id')->toArray();
        $userReactions = Reaction::where('user_id', $user->id)->whereIn('post_id', $postIds)->get()->keyBy('post_id');
        
        $commentsCount = DB::table('comments')
            ->select('post_id', DB::raw('COUNT(*) as total'))
            ->whereIn('post_id', $postIds)
            ->whereNotIn('user_id', $blockedIds)
            ->whereNull('deleted_at')
            ->groupBy('post_id')
            ->pluck('total', 'post_id');
            
        $repliesCount = DB::table('comment_replies')
            ->select('comments.post_id', DB::raw('COUNT(*) as total'))
            ->join('comments', 'comment_replies.comment_id', '=', 'comments.id')
            ->whereIn('comments.post_id', $postIds)
            ->whereNotIn('comment_replies.user_id', $blockedIds)
            ->whereNull('comments.deleted_at')
            ->groupBy('comments.post_id')
            ->pluck('total', 'post_id');
        
        $reactionStats = DB::table('reactions')
            ->select('post_id', 'emoji', DB::raw('COUNT(*) as count'))
            ->whereIn('post_id', $postIds)
            ->groupBy('post_id', 'emoji')
            ->get()
            ->groupBy('post_id');

        $baseUrl = config('app.url');

        $posts->getCollection()->transform(function($post) use ($user, $userLikes, $userReactions, $commentsCount, $repliesCount, $reactionStats, $baseUrl) {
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
                    'show_name' => $post->user->profile ? (bool)$post->user->profile->show_name : true,
                    'genero' => $post->user->profile->genero ?? null,
                ],
                'can_edit' => $post->user_id === $user->id,
                'can_delete' => $post->user_id === $user->id,
            ];
        });

        return response()->json($posts, 200);
    }

    public function show($id)
    {
        $user = Auth::user();
        if ($user->rol_id !== 4) return response()->json(['message' => 'No autorizado'], 403);

        $blockedIds = $user->getBlockedUserIds();

        $post = Post::with(['user.carrera', 'images'])
            ->withCount('likes')
            ->whereNotIn('user_id', $blockedIds)
            ->where('id', $id)
            ->where('estado', 'activo')
            ->firstOrFail();

        $userLiked = Like::where('user_id', $user->id)->where('post_id', $post->id)->exists();
        $userReaction = Reaction::where('user_id', $user->id)->where('post_id', $post->id)->first();

        $commentsCount = DB::table('comments')
            ->where('post_id', $post->id)
            ->whereNotIn('user_id', $blockedIds)
            ->count();
        $repliesCount = DB::table('comment_replies')
            ->join('comments', 'comment_replies.comment_id', '=', 'comments.id')
            ->where('comments.post_id', $post->id)
            ->whereNotIn('comment_replies.user_id', $blockedIds)
            ->count();

        $reactionStats = DB::table('reactions')
            ->select('emoji', DB::raw('COUNT(*) as count'))
            ->where('post_id', $post->id)
            ->groupBy('emoji')
            ->get();

        $baseUrl = config('app.url');

        $totalComments = $commentsCount + $repliesCount;
        
        $reactions = [];
        $reactionsTotal = 0;
        foreach ($reactionStats as $stat) {
            $reactions[$stat->emoji] = $stat->count;
            $reactionsTotal += $stat->count;
        }

        $formatted = [
            'id' => $post->id,
            'texto' => $post->texto,
            'created_at' => $post->created_at->diffForHumans(),
            'created_at_full' => $post->created_at->format('d/m/Y H:i'),
            'likes_count' => $post->likes_count,
            'comments_count' => $totalComments,
            'user_liked' => $userLiked,
            'user_reaction' => $userReaction->emoji ?? null,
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
                'show_name' => $post->user->profile ? (bool)$post->user->profile->show_name : true,
                'genero' => $post->user->profile->genero ?? null,
            ],
            'can_edit' => $post->user_id === $user->id,
            'can_delete' => $post->user_id === $user->id,
        ];

        return response()->json($formatted, 200);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->rol_id !== 4) return response()->json(['message' => 'No autorizado'], 403);

        $request->validate([
            'texto' => 'nullable|string|max:600',
            'imagenes' => 'nullable|array|max:4',
            'imagenes.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:10240',
        ]);

        // C1: Filtro de contenido inapropiado
        if (!empty($request->texto) && ContentFilterService::containsInappropriateContent($request->texto)) {
            return response()->json([
                'message' => 'Tu publicación contiene lenguaje inapropiado. Por favor revisa el contenido y vuelve a intentarlo.',
                'errors' => ['texto' => ['El contenido no cumple con las normas de la comunidad.']]
            ], 422);
        }

        if (empty($request->texto) && !$request->hasFile('imagenes')) {
            return response()->json([
                'message' => 'La publicación debe tener texto o al menos una imagen',
                'errors' => ['texto' => ['El campo texto es obligatorio cuando no hay imágenes.']]
            ], 422);
        }

        DB::beginTransaction();
        
        try {
            $post = Post::create([
                'user_id' => $user->id,
                'texto' => $request->texto,
                'tiene_video' => false,
            ]);

            // RF-081: Notificar menciones en el texto
            if (!empty($request->texto)) {
                preg_match_all('/@([a-zA-Z0-9_]+)/', $request->texto, $matches);
                if (!empty($matches[1])) {
                    $mentionedUsers = \App\Models\User::whereIn('username', $matches[1])->get();
                    foreach ($mentionedUsers as $mentionedUser) {
                        if ($mentionedUser->id !== $user->id) {
                            event(new \App\Events\UserGeneratedNotification(
                                $mentionedUser->id,
                                'post_mention',
                                $user->nombre . ' te ha mencionado en una publicación.',
                                'post',
                                $post->id,
                                ['username' => $user->username, 'url' => "/post/{$post->id}"]
                            ));
                        }
                    }
                }
            }

            if ($request->hasFile('imagenes')) {
                foreach ($request->file('imagenes') as $imagen) {
                    $path = $imagen->store('posts', config('filesystems.media_disk', 'public'));
                    if ($path) {
                        PostImage::create(['post_id' => $post->id, 'imagen_url' => $path]);
                    }
                }
            }

            DB::commit();

            $post->load(['user.carrera', 'images']);
            $baseUrl = config('app.url');

            return response()->json([
                'message' => 'Publicación creada',
                'post' => [
                    'id' => $post->id,
                    'texto' => $post->texto,
                    'created_at' => $post->created_at->diffForHumans(),
                    'created_at_full' => $post->created_at->format('d/m/Y H:i'),
                    'likes_count' => 0,
                    'comments_count' => 0,
                    'user_liked' => false,
                    'user_reaction' => null,
                    'reactions' => [],
                    'reactions_total' => 0,
                    'images' => $post->images->filter(fn($i) => $i->imagen_url)->map(fn($i) => [
                        'id' => $i->id,
                        'url' => $baseUrl . '/media/file?path=' . $i->imagen_url
                    ])->values()->toArray(),
                    'author' => [
                        'id' => $user->id,
                        'nombre' => $user->nombre,
                        'apellidos' => $user->apellidos ?? '',
                        'username' => $user->username,
                        'foto' => $user->foto ? $baseUrl . '/media/file?path=' . $user->foto : null,
                        'carrera' => $post->user->carrera->nombre ?? 'Sin carrera',
                        'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
                        'genero' => $user->profile->genero ?? null,
                    ],
                    'can_edit' => true,
                    'can_delete' => true,
                ]
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error', 'error' => $this->safeError($e)], 500);
        }
    }

    public function destroy($id)
    {
        $post = Post::findOrFail($id);
        if ($post->user_id !== Auth::id()) return response()->json(['message' => 'No autorizado'], 403);
        
        foreach ($post->images as $img) {
            if ($img->imagen_url) Storage::disk(config('filesystems.media_disk', 'public'))->delete($img->imagen_url);
        }
        
        $post->delete();
        return response()->json(['message' => 'Eliminado'], 200);
    }

    public function toggleLike($id)
    {
        $user = Auth::user();
        if ($user->rol_id !== 4) return response()->json(['message' => 'No autorizado'], 403);

        $post = Post::findOrFail($id);
        $like = Like::where('post_id', $id)->where('user_id', $user->id)->first();

        if ($like) {
            $like->delete();
            Reaction::where('post_id', $id)->where('user_id', $user->id)->delete();
            return response()->json(['liked' => false, 'likes_count' => $post->likes()->count()]);
        }

        DB::table('likes')->insert([
            'post_id' => $id,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($post->user_id !== $user->id) {
            event(new \App\Events\UserGeneratedNotification(
                $post->user_id,
                'post_like',
                $user->nombre . ' le dio me gusta a tu publicación.',
                'post',
                $post->id,
                ['username' => $user->username, 'url' => "/post/{$post->id}"]
            ));
        }

        return response()->json(['liked' => true, 'likes_count' => $post->likes()->count() + 1]);
    }

    public function react(Request $request, $id)
{
    $user = Auth::user();
    if ($user->rol_id !== 4) return response()->json(['message' => 'No autorizado'], 403);

    $request->validate(['emoji' => 'required|string|in:👍,👎,❤️,😂,😮,😢,😡']);

    Log::info('🎭 React', ['user' => $user->id, 'post' => $id, 'emoji' => $request->emoji]);
    
    // Eliminar reacción y like anteriores
    Reaction::where('post_id', $id)->where('user_id', $user->id)->delete();
    Like::where('post_id', $id)->where('user_id', $user->id)->delete();
    
    // Crear nueva reacción
    Reaction::create([
        'post_id' => $id,
        'user_id' => $user->id,
        'emoji' => $request->emoji
    ]);

    $post = Post::findOrFail($id);
    if ($post->user_id !== $user->id) {
        event(new \App\Events\UserGeneratedNotification(
            $post->user_id,
            'post_reaction',
            $user->nombre . ' ha reaccionado ' . $request->emoji . ' a tu publicación.',
            'post',
            $post->id,
            ['username' => $user->username, 'emoji' => $request->emoji, 'url' => "/post/{$post->id}"]
        ));
    }

    // Obtener estadísticas actualizadas
    $reactionStats = DB::table('reactions')
        ->select('emoji', DB::raw('COUNT(*) as count'))
        ->where('post_id', $id)
        ->groupBy('emoji')
        ->get();
    
    $reactions = [];
    $reactionsTotal = 0;
    foreach ($reactionStats as $stat) {
        $reactions[$stat->emoji] = $stat->count;
        $reactionsTotal += $stat->count;
    }

    Log::info('Reacción creada', ['stats' => $reactions]);

    return response()->json([
        'message' => 'Reacción agregada',
        'emoji' => $request->emoji,
        'reactions' => $reactions,
        'reactions_total' => $reactionsTotal
    ]);
}

    public function removeReaction($id)
    {
        $user = Auth::user();
        if ($user->rol_id !== 4) return response()->json(['message' => 'No autorizado'], 403);

        $reaction = Reaction::where('post_id', $id)->where('user_id', $user->id)->first();
        if (!$reaction) {
            return response()->json(['message' => 'Reacción no encontrada'], 404);
        }

        $reaction->delete();

        // Obtener estadísticas actualizadas
        $reactionStats = DB::table('reactions')
            ->select('emoji', DB::raw('COUNT(*) as count'))
            ->where('post_id', $id)
            ->groupBy('emoji')
            ->get();
        
        $reactions = [];
        $reactionsTotal = 0;
        foreach ($reactionStats as $stat) {
            $reactions[$stat->emoji] = $stat->count;
            $reactionsTotal += $stat->count;
        }

        return response()->json([
            'message' => 'Reacción eliminada',
            'reactions' => $reactions,
            'reactions_total' => $reactionsTotal
        ]);
    }

     public function getUserPosts($userId)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();

        // Validar que el usuario existe y es estudiante activo
        $user = User::where('id', $userId)
            ->where('estado', 'activo')
            ->where('rol_id', 4) // Solo estudiantes
            ->first();

        if (!$user) {
            return response()->json([
                'message' => 'Usuario no encontrado',
                'posts' => []
            ], 404);
        }

        // Verificar si hay bloqueo
        if ($currentUser->hasBlocked($userId) || $currentUser->isBlockedBy($userId)) {
            return response()->json([
                'posts' => [],
                'total' => 0,
            ], 200);
        }

        // Obtener posts del usuario
        $posts = Post::where('user_id', $userId)
            ->where('estado', 'activo')
            ->withAllRelations()
            ->recent()
            ->get();

        // Formatear posts - USAR 'author' en vez de 'user'
        $formattedPosts = $posts->map(function ($post) use ($currentUser) {
            // Procesar reacciones agrupadas por emoji
            $reactionsByEmoji = $post->reactions()
                ->selectRaw('emoji, COUNT(*) as count')
                ->groupBy('emoji')
                ->get()
                ->mapWithKeys(fn($r) => [$r->emoji => $r->count]);

            // Reacción del usuario actual
            $userReaction = $post->reactions()
                ->where('user_id', $currentUser->id)
                ->first();

            return [
                'id' => $post->id,
                'texto' => $post->texto,
                'tiene_video' => $post->tiene_video,
                'created_at' => $post->created_at->diffForHumans(),
                
                // CAMBIO: usar 'author' para consistencia con feed
                'author' => [
                    'id' => $post->user->id,
                    'nombre' => $post->user->nombre,
                    'apellidos' => $post->user->apellidos,
                    'username' => $post->user->username,
                    'foto' => $post->user->foto ? config('app.url') . '/media/file?path=' . $post->user->foto : null,
                    'carrera' => $post->user->carrera->nombre ?? 'Sin carrera',
                    'show_name' => $post->user->profile ? (bool)$post->user->profile->show_name : true,
                    'genero' => $post->user->profile->genero ?? null,
                ],
                
                'images' => $post->images->map(fn($img) => [
                    'id' => $img->id,
                    'url' => config('app.url') . '/media/file?path=' . $img->imagen_url,
                ]),
                
                'hashtags' => $post->hashtags->map(fn($tag) => [
                    'id' => $tag->id,
                    'nombre' => $tag->nombre,
                ]),
                
                'likes_count' => $post->likes()->count(),
                'is_liked' => $post->likes()->where('user_id', $currentUser->id)->exists(),
                'comments_count' => $post->comments()->count() + \DB::table('comment_replies')->join('comments', 'comment_replies.comment_id', '=', 'comments.id')->where('comments.post_id', $post->id)->whereNull('comments.deleted_at')->count(),
                
                // Reacciones con estructura correcta
                'reactions' => $reactionsByEmoji->toArray(),
                'reactions_total' => $reactionsByEmoji->sum(),
                'user_reaction' => $userReaction ? $userReaction->emoji : null,
                
                // Permiso de eliminar
                'can_delete' => $post->user_id === $currentUser->id,
            ];
        });

        return response()->json([
            'posts' => $formattedPosts,
            'total' => $formattedPosts->count(),
        ], 200);
    }

    public function getReactions($id)
    {
        $user = Auth::user();
        if ($user->rol_id !== 4) return response()->json(['message' => 'No autorizado'], 403);

        $post = Post::findOrFail($id);

        $reactions = Reaction::with(['user.profile', 'user.carrera'])
            ->where('post_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        $baseUrl = config('app.url');

        $formattedReactions = $reactions->map(function ($reaction) use ($baseUrl) {
            return [
                'id' => $reaction->id,
                'emoji' => $reaction->emoji,
                'created_at' => $reaction->created_at->diffForHumans(),
                'user' => [
                    'id' => $reaction->user->id,
                    'nombre' => $reaction->user->nombre,
                    'apellidos' => $reaction->user->apellidos ?? '',
                    'username' => $reaction->user->username,
                    'foto' => $reaction->user->foto ? $baseUrl . '/media/file?path=' . $reaction->user->foto : null,
                    'carrera' => $reaction->user->carrera->nombre ?? 'Sin carrera',
                    'show_name' => $reaction->user->profile ? (bool)$reaction->user->profile->show_name : true,
                    'genero' => $reaction->user->profile->genero ?? null,
                ]
            ];
        });

        // Agrupar por emoji para facilitar la UI
        $grouped = $formattedReactions->groupBy('emoji');

        return response()->json([
            'post_id' => $post->id,
            'total' => $formattedReactions->count(),
            'reactions_by_emoji' => $grouped,
            'all_reactions' => $formattedReactions
        ]);
    }
}




