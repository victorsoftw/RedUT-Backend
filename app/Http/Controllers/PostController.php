<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Hashtag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class PostController extends Controller
{
    /**
     * Obtener feed de posts
     * Filtros: todos, amigos, mi_carrera
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $filter = $request->query('filter', 'todos'); // todos, amigos, mi_carrera

        $query = Post::withAllRelations()->recent();

        switch ($filter) {
            case 'amigos':
                // Posts de usuarios que sigo
                $query->fromFollowing($user->id);
                break;
            
            case 'mi_carrera':
                // Posts de mi carrera
                $query->fromSameCareer($user->carrera_id);
                break;
            
            case 'todos':
            default:
                // Todos los posts (ya está configurado)
                break;
        }

        $posts = $query->paginate(10);

        // Agregar información adicional para cada post
        $posts->getCollection()->transform(function ($post) use ($user) {
            return [
                'id' => $post->id,
                'texto' => $post->texto,
                'tiene_video' => $post->tiene_video,
                'created_at' => $post->created_at->diffForHumans(),
                'user' => [
                    'id' => $post->user->id,
                    'nombre' => $post->user->nombre,
                    'username' => $post->user->username,
                    'foto' => $post->user->foto ? asset('storage/' . $post->user->foto) : null,
                    'carrera' => $post->user->carrera->nombre ?? 'Sin carrera',
                ],
                'images' => $post->images->map(function ($image) {
                    return [
                        'id' => $image->id,
                        'url' => asset('storage/' . $image->imagen_url),
                    ];
                }),
                'hashtags' => $post->hashtags->pluck('nombre'),
                'likes_count' => $post->likesCount(),
                'comments_count' => $post->commentsCount(),
                'is_liked_by_me' => $post->isLikedBy($user->id),
                'my_reaction' => $post->getUserReaction($user->id)?->emoji,
                'comments' => $post->comments->take(3)->map(function ($comment) {
                    return [
                        'id' => $comment->id,
                        'contenido' => $comment->contenido,
                        'created_at' => $comment->created_at->diffForHumans(),
                        'user' => [
                            'id' => $comment->user->id,
                            'nombre' => $comment->user->nombre,
                            'username' => $comment->user->username,
                            'foto' => $comment->user->foto ? asset('storage/' . $comment->user->foto) : null,
                        ],
                        'replies_count' => $comment->replies->count(),
                    ];
                }),
            ];
        });

        return response()->json($posts);
    }

    /**
     * Crear un nuevo post
     */
    public function store(Request $request)
    {
        $request->validate([
            'texto' => 'required|string|max:220',
            'imagenes.*' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:5120', // 5MB
            'tiene_video' => 'nullable|boolean',
        ]);

        $user = Auth::user();

        try {
            DB::beginTransaction();

            // Crear el post
            $post = Post::create([
                'user_id' => $user->id,
                'texto' => $request->texto,
                'tiene_video' => $request->tiene_video ?? false,
            ]);

            // Subir imágenes (si hay)
            if ($request->hasFile('imagenes')) {
                foreach ($request->file('imagenes') as $imagen) {
                    $path = $imagen->store('posts/' . $user->id, 'public');
                    
                    $post->images()->create([
                        'imagen_url' => $path,
                    ]);
                }
            }

            // Extraer y guardar hashtags
            $this->extractAndSaveHashtags($post, $request->texto);

            DB::commit();

            // Cargar relaciones
            $post->load([
                'user:id,nombre,username,foto,carrera_id',
                'user.carrera:id,nombre',
                'images',
                'hashtags',
            ]);

            return response()->json([
                'message' => 'Post creado exitosamente',
                'post' => $this->formatPost($post, $user),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error al crear el post',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener un post específico
     */
    public function show($id)
    {
        $user = Auth::user();
        
        $post = Post::withAllRelations()->findOrFail($id);

        return response()->json($this->formatPost($post, $user));
    }

    /**
     * Actualizar un post
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'texto' => 'sometimes|required|string|max:220',
        ]);

        $user = Auth::user();
        $post = Post::findOrFail($id);

        // Verificar que el usuario sea el dueño
        if ($post->user_id !== $user->id) {
            return response()->json([
                'message' => 'No tienes permiso para editar este post'
            ], 403);
        }

        $post->update([
            'texto' => $request->texto,
        ]);

        // Actualizar hashtags
        $this->extractAndSaveHashtags($post, $request->texto);

        return response()->json([
            'message' => 'Post actualizado',
            'post' => $this->formatPost($post, $user),
        ]);
    }

    /**
     * Eliminar un post
     */
    public function destroy($id)
    {
        $user = Auth::user();
        $post = Post::findOrFail($id);

        // Verificar que el usuario sea el dueño
        if ($post->user_id !== $user->id) {
            return response()->json([
                'message' => 'No tienes permiso para eliminar este post'
            ], 403);
        }

        // Eliminar imágenes del storage
        foreach ($post->images as $image) {
            Storage::disk('public')->delete($image->imagen_url);
        }

        $post->delete();

        return response()->json([
            'message' => 'Post eliminado exitosamente'
        ]);
    }

    /**
     * Dar/quitar like a un post
     */
    public function toggleLike($id)
    {
        $user = Auth::user();
        $post = Post::findOrFail($id);

        $like = $post->likes()->where('user_id', $user->id)->first();

        if ($like) {
            // Ya le dio like, quitarlo
            $like->delete();
            $liked = false;
        } else {
            // No le ha dado like, agregarlo
            $post->likes()->create([
                'user_id' => $user->id,
            ]);
            $liked = true;
        }

        return response()->json([
            'liked' => $liked,
            'likes_count' => $post->likesCount(),
        ]);
    }

    /**
     * Agregar/cambiar reacción a un post
     */
    public function react(Request $request, $id)
    {
        $request->validate([
            'emoji' => 'required|string|max:10',
        ]);

        $user = Auth::user();
        $post = Post::findOrFail($id);

        // Buscar si ya tiene una reacción
        $reaction = $post->reactions()->where('user_id', $user->id)->first();

        if ($reaction) {
            // Actualizar reacción
            $reaction->update(['emoji' => $request->emoji]);
        } else {
            // Crear nueva reacción
            $post->reactions()->create([
                'user_id' => $user->id,
                'emoji' => $request->emoji,
            ]);
        }

        return response()->json([
            'message' => 'Reacción agregada',
            'emoji' => $request->emoji,
        ]);
    }

    /**
     * Quitar reacción de un post
     */
    public function removeReaction($id)
    {
        $user = Auth::user();
        $post = Post::findOrFail($id);

        $post->reactions()->where('user_id', $user->id)->delete();

        return response()->json([
            'message' => 'Reacción eliminada',
        ]);
    }

    // ============================================
    // MÉTODOS PRIVADOS DE AYUDA
    // ============================================

    /**
     * Extraer hashtags del texto y guardarlos
     */
    private function extractAndSaveHashtags(Post $post, string $texto)
    {
        // Buscar hashtags en el texto (#palabra)
        preg_match_all('/#(\w+)/u', $texto, $matches);
        
        $hashtags = $matches[1] ?? [];
        
        if (empty($hashtags)) {
            return;
        }

        $hashtagIds = [];
        
        foreach ($hashtags as $hashtagName) {
            // Crear o encontrar el hashtag
            $hashtag = Hashtag::firstOrCreate([
                'nombre' => strtolower($hashtagName),
            ]);
            
            $hashtagIds[] = $hashtag->id;
        }

        // Sincronizar hashtags con el post
        $post->hashtags()->sync($hashtagIds);
    }

    /**
     * Formatear post para la respuesta
     */
    private function formatPost(Post $post, $user)
    {
        return [
            'id' => $post->id,
            'texto' => $post->texto,
            'tiene_video' => $post->tiene_video,
            'created_at' => $post->created_at->diffForHumans(),
            'user' => [
                'id' => $post->user->id,
                'nombre' => $post->user->nombre,
                'username' => $post->user->username,
                'foto' => $post->user->foto ? asset('storage/' . $post->user->foto) : null,
                'carrera' => $post->user->carrera->nombre ?? 'Sin carrera',
            ],
            'images' => $post->images->map(function ($image) {
                return [
                    'id' => $image->id,
                    'url' => asset('storage/' . $image->imagen_url),
                ];
            }),
            'hashtags' => $post->hashtags->pluck('nombre'),
            'likes_count' => $post->likesCount(),
            'comments_count' => $post->commentsCount(),
            'is_liked_by_me' => $post->isLikedBy($user->id),
            'my_reaction' => $post->getUserReaction($user->id)?->emoji,
        ];
    }
}
