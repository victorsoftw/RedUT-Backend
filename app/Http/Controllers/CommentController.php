<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Services\ContentFilterService;
use App\Models\CommentReply;
use App\Models\Like;
use App\Models\Post;
use App\Events\UserGeneratedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CommentController extends Controller
{
    public function index($postId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4) {
            return response()->json(['comments' => [], 'message' => 'No autorizado'], 403);
        }

        // La publicación debe ser visible para este estudiante (alcance por universidad)
        $postVisible = Post::find($postId);
        if (!$postVisible || !$postVisible->esVisiblePara($user)) {
            return response()->json(['message' => 'Publicación no encontrada'], 404);
        }

        $blockedIds = $user->getBlockedUserIds();

        $comments = Comment::where('post_id', $postId)
            ->whereNotIn('user_id', $blockedIds)
            ->with(['user:id,nombre,apellidos,username,foto'])
            ->orderBy('created_at', 'asc')
            ->get();

        $commentIds = $comments->pluck('id');
        
        // Sin whereNull para reply_id
        $userCommentLikes = Like::where('user_id', $user->id)
            ->whereIn('comment_id', $commentIds)
            ->whereNull('post_id') // IMPORTANTE: solo likes de comentarios
            ->whereNull('reply_id')
            ->pluck('comment_id')
            ->toArray();

        $baseUrl = config('app.url');

        $formatted = $comments->map(function($comment) use ($user, $userCommentLikes, $baseUrl, $blockedIds) {
            $replies = CommentReply::where('comment_id', $comment->id)
                ->whereNotIn('user_id', $blockedIds)
                ->with(['user:id,nombre,apellidos,username,foto'])
                ->orderBy('created_at', 'asc')
                ->get();

            $replyIds = $replies->pluck('id');
            
            $userReplyLikes = Like::where('user_id', $user->id)
                ->whereIn('reply_id', $replyIds)
                ->whereNull('post_id') // IMPORTANTE
                ->pluck('reply_id')
                ->toArray();

            // Contar SOLO likes de este comentario
            $commentLikesCount = Like::where('comment_id', $comment->id)
                ->whereNull('post_id') // CLAVE: excluir likes de posts
                ->whereNull('reply_id') // CLAVE: excluir likes de respuestas
                ->count();

            return [
                'id' => $comment->id,
                'contenido' => $comment->contenido,
                'created_at' => $comment->created_at->diffForHumans(),
                'likes_count' => $commentLikesCount,
                'replies_count' => $replies->count(),
                'user_liked' => in_array($comment->id, $userCommentLikes),
                'user' => [
                    'id' => $comment->user->id,
                    'nombre' => $comment->user->nombre,
                    'apellidos' => $comment->user->apellidos ?? '',
                    'username' => $comment->user->username,
                    'foto' => $comment->user->foto ? $baseUrl . '/media/file?path=' . $comment->user->foto : null,
                ],
                'replies' => $replies->map(function($reply) use ($user, $userReplyLikes, $baseUrl) {
                    // Contar SOLO likes de esta respuesta
                    $replyLikesCount = Like::where('reply_id', $reply->id)
                        ->whereNull('post_id')
                        ->count();
                    
                    return [
                        'id' => $reply->id,
                        'contenido' => $reply->contenido,
                        'created_at' => $reply->created_at->diffForHumans(),
                        'likes_count' => $replyLikesCount,
                        'user_liked' => in_array($reply->id, $userReplyLikes),
                        'user' => [
                            'id' => $reply->user->id,
                            'nombre' => $reply->user->nombre,
                            'apellidos' => $reply->user->apellidos ?? '',
                            'username' => $reply->user->username,
                            'foto' => $reply->user->foto ? $baseUrl . '/media/file?path=' . $reply->user->foto : null,
                        ],
                        'can_delete' => $reply->user_id === $user->id,
                    ];
                }),
                'can_delete' => $comment->user_id === $user->id,
            ];
        });

        return response()->json(['comments' => $formatted], 200);
    }

    public function store(Request $request, $postId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // La publicación debe ser visible para este estudiante (alcance por universidad)
        $postVisible = Post::find($postId);
        if (!$postVisible || !$postVisible->esVisiblePara($user)) {
            return response()->json(['message' => 'Publicación no encontrada'], 404);
        }

        $request->validate(['contenido' => 'required|string|max:500']);

        // C1: Filtro de contenido inapropiado
        if (ContentFilterService::containsInappropriateContent($request->contenido)) {
            return response()->json(['message' => 'Tu comentario contiene lenguaje inapropiado y no puede publicarse.'], 422);
        }

        $comment = Comment::create([
            'post_id' => $postId,
            'user_id' => $user->id,
            'contenido' => $request->contenido,
        ]);

        $comment->load('user');
        $baseUrl = config('app.url');

        $post = Post::find($postId);
        if ($post && $post->user_id !== $user->id) {
            event(new UserGeneratedNotification(
                $post->user_id,
                'new_comment',
                $user->nombre . ' comentó en tu publicación.',
                'post',
                $postId,
                ['username' => $user->username, 'url' => "/post/{$postId}"]
            ));
        }

        return response()->json([
            'comment' => [
                'id' => $comment->id,
                'contenido' => $comment->contenido,
                'created_at' => $comment->created_at->diffForHumans(),
                'likes_count' => 0,
                'replies_count' => 0,
                'user_liked' => false,
                'user' => [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos ?? '',
                    'username' => $user->username,
                    'foto' => $user->foto ? $baseUrl . '/media/file?path=' . $user->foto : null,
                ],
                'replies' => [],
                'can_delete' => true,
            ]
        ], 201);
    }

    public function destroy($postId, $commentId)
    {
        $comment = Comment::where('post_id', $postId)->where('id', $commentId)->firstOrFail();

        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $comment->delete();
        return response()->json(['message' => 'Comentario eliminado'], 200);
    }

    public function toggleLike($postId, $commentId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4) {
            Log::info(' Usuario no es estudiante', ['user_id' => $user->id, 'rol' => $user->rol_id]);
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $comment = Comment::where('post_id', $postId)->where('id', $commentId)->firstOrFail();

        Log::info(' toggleLike comentario', [
            'user_id' => $user->id,
            'post_id' => $postId,
            'comment_id' => $commentId
        ]);

        // Buscar like SIN post_id
        $like = Like::where('comment_id', $comment->id)
            ->where('user_id', $user->id)
            ->whereNull('post_id')
            ->whereNull('reply_id')
            ->first();

        if ($like) {
            $like->delete();
            $liked = false;
            Log::info('➖ Like eliminado');
        } else {
            $created = Like::create([
                'comment_id' => $comment->id,
                'user_id' => $user->id,
                // NO incluir post_id
            ]);
            $liked = true;
            Log::info('➕ Like creado', ['like_id' => $created->id]);

            if ($comment->user_id !== $user->id) {
                event(new UserGeneratedNotification(
                    $comment->user_id,
                    'comment_like',
                    $user->nombre . ' le dio me gusta a tu comentario.',
                    'comment',
                    $comment->id,
                    ['username' => $user->username, 'url' => "/post/{$postId}"]
                ));
            }
        }

        // Contar likes SIN post_id
        $likesCount = Like::where('comment_id', $comment->id)
            ->whereNull('post_id')
            ->whereNull('reply_id')
            ->count();

        Log::info('📊 Resultado', ['liked' => $liked, 'total_likes' => $likesCount]);

        return response()->json(['liked' => $liked, 'likes_count' => $likesCount], 200);
    }

    public function storeReply(Request $request, $postId, $commentId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // La publicación debe ser visible para este estudiante (alcance por universidad)
        $postVisible = Post::find($postId);
        if (!$postVisible || !$postVisible->esVisiblePara($user)) {
            return response()->json(['message' => 'Publicación no encontrada'], 404);
        }

        $request->validate(['contenido' => 'required|string|max:500']);

        // C1: Filtro de contenido inapropiado
        if (ContentFilterService::containsInappropriateContent($request->contenido)) {
            return response()->json(['message' => 'Tu respuesta contiene lenguaje inapropiado y no puede publicarse.'], 422);
        }

        $reply = CommentReply::create([
            'comment_id' => $commentId,
            'user_id' => $user->id,
            'contenido' => $request->contenido,
        ]);

        $reply->load('user');
        $baseUrl = config('app.url');

        $parentComment = Comment::find($commentId);
        if ($parentComment && $parentComment->user_id !== $user->id) {
            event(new UserGeneratedNotification(
                $parentComment->user_id,
                'new_reply',
                $user->nombre . ' respondió a tu comentario.',
                'comment_reply',
                $reply->id,
                ['username' => $user->username, 'url' => "/post/{$postId}"]
            ));
        }

        return response()->json([
            'reply' => [
                'id' => $reply->id,
                'contenido' => $reply->contenido,
                'created_at' => $reply->created_at->diffForHumans(),
                'likes_count' => 0,
                'user_liked' => false,
                'user' => [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos ?? '',
                    'username' => $user->username,
                    'foto' => $user->foto ? $baseUrl . '/media/file?path=' . $user->foto : null,
                ],
                'can_delete' => true,
            ]
        ], 201);
    }

    public function destroyReply($postId, $commentId, $replyId)
    {
        $reply = CommentReply::where('comment_id', $commentId)->where('id', $replyId)->firstOrFail();

        if ($reply->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $reply->delete();
        return response()->json(['message' => 'Respuesta eliminada'], 200);
    }

    public function toggleReplyLike($replyId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4) {
            Log::info(' Usuario no es estudiante (reply)', ['user_id' => $user->id]);
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $reply = CommentReply::findOrFail($replyId);

        Log::info(' toggleLike respuesta', [
            'user_id' => $user->id,
            'reply_id' => $replyId,
            'comment_id' => $reply->comment_id
        ]);

        // Buscar like SIN post_id
        $like = Like::where('reply_id', $reply->id)
            ->where('user_id', $user->id)
            ->whereNull('post_id')
            ->first();

        if ($like) {
            $like->delete();
            $liked = false;
            Log::info('➖ Like en respuesta eliminado');
        } else {
            $created = Like::create([
                'comment_id' => $reply->comment_id,
                'reply_id' => $reply->id,
                'user_id' => $user->id,
                // NO incluir post_id
            ]);
            $liked = true;
            Log::info('➕ Like en respuesta creado', ['like_id' => $created->id]);

            if ($reply->user_id !== $user->id) {
                $post_id_for_url = \App\Models\Comment::where('id', $reply->comment_id)->value('post_id');
                event(new UserGeneratedNotification(
                    $reply->user_id,
                    'comment_like',
                    $user->nombre . ' le dio me gusta a tu respuesta.',
                    'comment_reply',
                    $reply->id,
                    ['username' => $user->username, 'url' => "/post/{$post_id_for_url}"]
                ));
            }
        }

        // Contar likes SIN post_id
        $likesCount = Like::where('reply_id', $reply->id)
            ->whereNull('post_id')
            ->count();

        Log::info('📊 Resultado reply', ['liked' => $liked, 'total_likes' => $likesCount]);

        return response()->json(['liked' => $liked, 'likes_count' => $likesCount], 200);
    }
}




