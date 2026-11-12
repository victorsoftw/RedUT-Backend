<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Events\UserGeneratedNotification;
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
        $estado = $request->get('estado', $request->get('status')); // activo | oculto
        $estado = ['active' => 'activo', 'hidden' => 'oculto'][$estado] ?? $estado;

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

        if (in_array($estado, ['activo', 'oculto'], true)) {
            $query->where('estado', $estado);
        }

        $posts = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Video (si tiene) con su URL lista para reproducir en el panel
        $posts->getCollection()->each(fn($p) => $p->setAttribute('video', PostController::videoPayload($p)));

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

        $post->setAttribute('video', PostController::videoPayload($post));

        return response()->json([
            'success' => true,
            'data' => $post
        ]);
    }

    /**
     * RF-240: Ocultar publicación temporalmente
     */
    public function hide(Request $request, $id)
    {
        $data = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $post = Post::find($id);

        if (!$post) {
            return response()->json(['success' => false, 'message' => 'Publicación no encontrada'], 404);
        }

        $post->estado = 'oculto';
        $post->save();

        $motivo = trim((string) ($data['reason'] ?? ''));
        $this->notifyAuthor(
            $post,
            'Un moderador ocultó tu publicación. Motivo: ' . ($motivo !== '' ? $motivo : 'no cumple con las normas de la comunidad.'),
            ['reason' => $motivo !== '' ? $motivo : null, 'action' => 'hidden']
        );

        return response()->json([
            'success' => true,
            'message' => 'Publicación ocultada. Se notificó al autor.'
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

        $this->notifyAuthor($post, 'Tu publicación volvió a estar visible para la comunidad.', ['action' => 'restored']);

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
        $post = Post::with('images')->find($id);

        if (!$post) {
            return response()->json(['success' => false, 'message' => 'Publicación no encontrada'], 404);
        }

        // Antes se intentaba guardar estado = 'eliminado', que la columna no acepta
        // (solo 'activo' u 'oculto') y la petición fallaba con error 500.
        // Eliminar es definitivo: se borran las imágenes y la publicación
        // (comentarios, reacciones y reportes se borran en cascada).
        $authorId = $post->user_id;
        $disk = config('filesystems.media_disk', 'public');

        foreach ($post->images as $img) {
            if ($img->imagen_url) {
                try {
                    Storage::disk($disk)->delete($img->imagen_url);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        if ($post->video_url) {
            try {
                Storage::disk($disk)->delete($post->video_url);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $post->delete();

        event(new UserGeneratedNotification(
            $authorId,
            'report_status',
            'Un moderador eliminó una de tus publicaciones por no cumplir con las normas de la comunidad.',
            null,
            null,
            ['url' => '/notificaciones', 'action' => 'deleted']
        ));

        return response()->json([
            'success' => true,
            'message' => 'Publicación eliminada permanentemente'
        ]);
    }

    /** Aviso al autor de la publicación (aparece en sus notificaciones). */
    private function notifyAuthor(Post $post, string $mensaje, array $extra = []): void
    {
        event(new UserGeneratedNotification(
            $post->user_id,
            'report_status',
            $mensaje,
            'post',
            $post->id,
            array_merge(['url' => '/notificaciones'], $extra)
        ));
    }
}
