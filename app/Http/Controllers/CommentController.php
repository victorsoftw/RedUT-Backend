<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommentReply;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    /**
     * Obtener comentarios de un post
     */
    public function index($postId)
    {
        $post = Post::findOrFail($postId);
        $user = Auth::user();

        $comments = Comment::where('post_id', $postId)
            ->with([
                'user:id,nombre,username,foto',
                'replies.user:id,nombre,username,foto',
            ])
            ->latest()
            ->get();

        $comments = $comments->map(function ($comment) use ($user) {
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
                'replies' => $comment->replies->map(function ($reply) {
                    return [
                        'id' => $reply->id,
                        'contenido' => $reply->contenido,
                        'created_at' => $reply->created_at->diffForHumans(),
                        'user' => [
                            'id' => $reply->user->id,
                            'nombre' => $reply->user->nombre,
                            'username' => $reply->user->username,
                            'foto' => $reply->user->foto ? asset('storage/' . $reply->user->foto) : null,
                        ],
                    ];
                }),
            ];
        });

        return response()->json([
            'comments' => $comments,
        ]);
    }

    /**
     * Crear un comentario en un post
     */
    public function store(Request $request, $postId)
    {
        $request->validate([
            'contenido' => 'required|string|max:500',
        ]);

        $user = Auth::user();
        $post = Post::findOrFail($postId);

        $comment = Comment::create([
            'post_id' => $postId,
            'user_id' => $user->id,
            'contenido' => $request->contenido,
        ]);

        $comment->load('user:id,nombre,username,foto');

        return response()->json([
            'message' => 'Comentario creado',
            'comment' => [
                'id' => $comment->id,
                'contenido' => $comment->contenido,
                'created_at' => $comment->created_at->diffForHumans(),
                'user' => [
                    'id' => $comment->user->id,
                    'nombre' => $comment->user->nombre,
                    'username' => $comment->user->username,
                    'foto' => $comment->user->foto ? asset('storage/' . $comment->user->foto) : null,
                ],
                'replies_count' => 0,
                'replies' => [],
            ],
        ], 201);
    }

    /**
     * Actualizar un comentario
     */
    public function update(Request $request, $postId, $commentId)
    {
        $request->validate([
            'contenido' => 'required|string|max:500',
        ]);

        $user = Auth::user();
        $comment = Comment::where('post_id', $postId)
            ->where('id', $commentId)
            ->firstOrFail();

        // Verificar que el usuario sea el dueño
        if ($comment->user_id !== $user->id) {
            return response()->json([
                'message' => 'No tienes permiso para editar este comentario'
            ], 403);
        }

        $comment->update([
            'contenido' => $request->contenido,
        ]);

        return response()->json([
            'message' => 'Comentario actualizado',
            'comment' => $comment,
        ]);
    }

    /**
     * Eliminar un comentario
     */
    public function destroy($postId, $commentId)
    {
        $user = Auth::user();
        $comment = Comment::where('post_id', $postId)
            ->where('id', $commentId)
            ->firstOrFail();

        // Verificar que el usuario sea el dueño
        if ($comment->user_id !== $user->id) {
            return response()->json([
                'message' => 'No tienes permiso para eliminar este comentario'
            ], 403);
        }

        $comment->delete();

        return response()->json([
            'message' => 'Comentario eliminado',
        ]);
    }

    /**
     * Crear una respuesta a un comentario
     */
    public function storeReply(Request $request, $postId, $commentId)
    {
        $request->validate([
            'contenido' => 'required|string|max:500',
        ]);

        $user = Auth::user();
        $comment = Comment::where('post_id', $postId)
            ->where('id', $commentId)
            ->firstOrFail();

        $reply = CommentReply::create([
            'comment_id' => $commentId,
            'user_id' => $user->id,
            'contenido' => $request->contenido,
        ]);

        $reply->load('user:id,nombre,username,foto');

        return response()->json([
            'message' => 'Respuesta creada',
            'reply' => [
                'id' => $reply->id,
                'contenido' => $reply->contenido,
                'created_at' => $reply->created_at->diffForHumans(),
                'user' => [
                    'id' => $reply->user->id,
                    'nombre' => $reply->user->nombre,
                    'username' => $reply->user->username,
                    'foto' => $reply->user->foto ? asset('storage/' . $reply->user->foto) : null,
                ],
            ],
        ], 201);
    }

    /**
     * Actualizar una respuesta
     */
    public function updateReply(Request $request, $postId, $commentId, $replyId)
    {
        $request->validate([
            'contenido' => 'required|string|max:500',
        ]);

        $user = Auth::user();
        $reply = CommentReply::where('comment_id', $commentId)
            ->where('id', $replyId)
            ->firstOrFail();

        // Verificar que el usuario sea el dueño
        if ($reply->user_id !== $user->id) {
            return response()->json([
                'message' => 'No tienes permiso para editar esta respuesta'
            ], 403);
        }

        $reply->update([
            'contenido' => $request->contenido,
        ]);

        return response()->json([
            'message' => 'Respuesta actualizada',
            'reply' => $reply,
        ]);
    }

    /**
     * Eliminar una respuesta
     */
    public function destroyReply($postId, $commentId, $replyId)
    {
        $user = Auth::user();
        $reply = CommentReply::where('comment_id', $commentId)
            ->where('id', $replyId)
            ->firstOrFail();

        // Verificar que el usuario sea el dueño
        if ($reply->user_id !== $user->id) {
            return response()->json([
                'message' => 'No tienes permiso para eliminar esta respuesta'
            ], 403);
        }

        $reply->delete();

        return response()->json([
            'message' => 'Respuesta eliminada',
        ]);
    }

    /**
     * Dar/quitar like a un comentario
     */
    public function toggleLike($postId, $commentId)
    {
        $user = Auth::user();
        $comment = Comment::where('post_id', $postId)
            ->where('id', $commentId)
            ->firstOrFail();

        $like = $comment->likes()->where('user_id', $user->id)->first();

        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            $comment->likes()->create([
                'user_id' => $user->id,
            ]);
            $liked = true;
        }

        return response()->json([
            'liked' => $liked,
            'likes_count' => $comment->likes()->count(),
        ]);
    }
}