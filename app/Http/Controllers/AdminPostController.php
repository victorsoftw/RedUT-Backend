<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminPostController extends Controller
{
    /**
     * RF-235: Ver lista de publicaciones recientes
     * RF-236: Buscar publicación específica
     * RF-242: Ver historial de publicaciones eliminadas
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 20);
        $search = $request->get('search');
        $estado = $request->get('estado'); // activo, oculto, eliminado

        $query = Post::with([
            'user:id,nombre,apellidos,username,email,foto',
            'images'
        ])->withCount(['likes', 'comments']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('texto', 'like', "%{$search}%")
                  ->orWhere('id', $search)
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nombre', 'like', "%{$search}%")
                         ->orWhere('apellidos', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%");
                  });
            });
        }

        if ($estado) {
            $query->where('estado', $estado);
        }

        $posts = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $posts
        ]);
    }

    /**
     * RF-237: Ver detalle completo de una publicación
     * RF-238: Ver perfil del autor (incluido en la respuesta)
     */
    public function show($id)
    {
        $post = Post::with([
            'user', 
            'user.profile',
            'user.carrera',
            'images',
            'hashtags'
        ])
        ->withCount(['likes', 'comments'])
        ->find($id);

        if (!$post) {
            return response()->json(['success' => false, 'message' => 'Publicación no encontrada'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $post
        ]);
    }

    /**
     * RF-240: Ocultar publicación temporalmente
     */
    public function hide($id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['success' => false, 'message' => 'Publicación no encontrada'], 404);
        }

        $post->estado = 'oculto';
        $post->save();

        return response()->json([
            'success' => true,
            'message' => 'Publicación ocultada exitosamente'
        ]);
    }

    /**
     * RF-241: Restaurar publicación oculta (o eliminada lógicamente)
     */
    public function restore($id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['success' => false, 'message' => 'Publicación no encontrada'], 404);
        }

        $post->estado = 'activo';
        $post->save();

        return response()->json([
            'success' => true,
            'message' => 'Publicación restaurada exitosamente'
        ]);
    }

    /**
     * RF-239: Eliminar publicación inapropiada
     */
    public function destroy($id, Request $request)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['success' => false, 'message' => 'Publicación no encontrada'], 404);
        }

        $force = $request->get('force', false);

        if ($force) {
            // Eliminar imágenes de storage si es eliminación física
            foreach ($post->images as $img) {
                if ($img->imagen_url) {
                    Storage::disk(config('filesystems.media_disk', 'public'))->delete($img->imagen_url);
                }
            }
            $post->delete();
            $message = 'Publicación eliminada permanentemente';
        } else {
            // Eliminación lógica (estado = eliminado)
            $post->estado = 'eliminado';
            $post->save();
            $message = 'Publicación marcada como eliminada';
        }

        return response()->json([
            'success' => true,
            'message' => $message
        ]);
    }
}




