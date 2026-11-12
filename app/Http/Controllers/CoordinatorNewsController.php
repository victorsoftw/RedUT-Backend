<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\News;
use App\Models\NewsImage;
use App\Models\NewsAttachment;
use App\Models\NewsCommentReply;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\NotifyNewPublication;

class CoordinatorNewsController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $query = News::with([
            'createdBy:id,nombre,apellidos,foto,email',
            'images',
            'attachments',
            'reactions'
        ])
        ->where('universidad_id', Auth::user()->universidadActualId()) // noticias solo de su universidad
        ->withCount('comments')
        ->withCount('reactions')
        ->orderBy('created_at', 'desc');
        
        if ($request->has('tipo'))      { $query->where('tipo', $request->tipo); }
        if ($request->has('date_from')) { $query->whereDate('created_at', '>=', $request->date_from); }
        
        $paginator = $query->paginate(15);

        $newsIds = $paginator->pluck('id');
        $repliesCount = DB::table('news_comment_replies')
            ->join('news_comments', 'news_comment_replies.comment_id', '=', 'news_comments.id')
            ->select('news_comments.news_id', DB::raw('COUNT(*) as total'))
            ->whereIn('news_comments.news_id', $newsIds)
            ->whereNull('news_comment_replies.deleted_at')
            ->whereNull('news_comments.deleted_at')
            ->groupBy('news_comments.news_id')
            ->pluck('total', 'news_id');

        $paginator->getCollection()->transform(function ($news) use ($userId, $repliesCount) {
            $baseCommentsCount = $news->comments_count ?? 0;
            $replyCount = $repliesCount[$news->id] ?? 0;
            
            $news->comments_count = $baseCommentsCount + $replyCount;
            $news->reactions_total = $news->reactions_count ?? 0;
            $news->reactions_grouped = $news->reactions->groupBy('emoji')->map->count();
            $news->user_reaction = $news->reactions->where('user_id', $userId)->first()?->emoji ?? null;
            
            $news->unsetRelation('reactions');
            $news->reactions = $news->reactions_grouped;
            return $news;
        });
        
        return response()->json($paginator);
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipo'       => 'required|in:noticia,anuncio',
            'titulo'     => 'required|string|max:255',
            'contenido'  => 'required|string',
            'imagenes'   => 'nullable|array|max:20',
            'imagenes.*' => 'image|max:5120',
            'adjunto'    => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $user = Auth::user();
        DB::beginTransaction();
        try {
            $news = News::create([
                'created_by'        => $user->id,
                'universidad_id'    => $user->universidadActualId(),
                'tipo'              => $request->tipo,
                'titulo'            => $request->titulo,
                'contenido'         => $request->contenido,
                'publicado'         => true,
                'fecha_publicacion' => now(),
            ]);

            if ($request->hasFile('imagenes')) {
                foreach ($request->file('imagenes') as $index => $imagen) {
                    $path = $imagen->store('news', config('filesystems.media_disk', 'public'));
                    if ($index === 0) { $news->update(['imagen_portada' => $path]); }
                    NewsImage::create(['news_id' => $news->id, 'imagen_url' => $path, 'orden' => $index]);
                }
            }

            if ($request->hasFile('adjunto')) {
                $pdf = $request->file('adjunto');
                $path = $pdf->store('news/attachments', config('filesystems.media_disk', 'public'));
                NewsAttachment::create([
                    'news_id'        => $news->id,
                    'archivo_url'    => $path,
                    'nombre_archivo' => $pdf->getClientOriginalName(),
                    'tipo_archivo'   => 'pdf',
                    'tamano_mb'      => round($pdf->getSize() / 1048576, 2),
                ]);
            }

            DB::commit();
            $news->load(['images', 'attachments']);
            
            // Despachar notificación
            NotifyNewPublication::dispatch('news', $news->id, $news->titulo);
            
            return response()->json(['message' => 'Noticia creada', 'news' => $news], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating news: ' . $e->getMessage());
            return response()->json(['message' => 'No se pudo guardar la noticia (las imágenes no se subieron). Intenta de nuevo.', 'error' => $this->safeError($e)], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $news = News::findOrFail($id);
        if ($news->created_by !== Auth::id()) {
            return response()->json(['error' => 'No autorizado'], 403);
        }
        $news->update($request->except(['imagenes', 'adjunto', 'created_by', 'universidad_id']));
        return response()->json(['message' => 'Noticia actualizada', 'news' => $news]);
    }

    public function destroy($id)
    {
        $news = News::findOrFail($id);
        if ($news->created_by !== Auth::id()) {
            return response()->json(['error' => 'No autorizado'], 403);
        }
        $news->delete();
        return response()->json(['message' => 'Noticia eliminada']);
    }



    public function react(Request $request, $id)
    {
        $news = News::findOrFail($id);
        $user = Auth::user();
        
        $reaction = $request->input('reaction');
        if (!$reaction) {
            \App\Models\NewsReaction::where('news_id', $id)->where('user_id', $user->id)->delete();
            $message = 'Reacción eliminada';
            $reactionEmoji = null;
        } else {
            $newsReaction = \App\Models\NewsReaction::updateOrCreate(
                ['news_id' => $id, 'user_id' => $user->id],
                ['emoji' => $reaction]
            );
            $message = 'Reacción guardada';
            $reactionEmoji = $newsReaction->emoji;
        }

        $reactionStats = DB::table('news_reactions')
            ->select('emoji', DB::raw('COUNT(*) as count'))
            ->where('news_id', $id)
            ->groupBy('emoji')
            ->get();
        
        $reactions = [];
        $reactionsTotal = 0;
        foreach ($reactionStats as $stat) {
            $reactions[$stat->emoji] = $stat->count;
            $reactionsTotal += $stat->count;
        }

        return response()->json([
            'message' => $message, 
            'emoji' => $reactionEmoji,
            'reactions' => $reactions,
            'reactions_total' => $reactionsTotal
        ]);
    }

    public function getReactions($id)
    {
        $user = Auth::user();

        $news = News::findOrFail($id);

        $reactions = \App\Models\NewsReaction::with(['user.profile', 'user.carrera'])
            ->where('news_id', $id)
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
                ]
            ];
        });

        return response()->json([
            'all_reactions' => $formattedReactions
        ], 200);
    }

    public function getComments(Request $request, $id)
    {
        $news = News::findOrFail($id);
        $user = Auth::user();
        $blockedIds = $user->getBlockedUserIds();

        $comments = \App\Models\NewsComment::with('user:id,nombre,apellidos,username,foto')
                    ->where('news_id', $id)
                    ->whereNotIn('user_id', $blockedIds)
                    ->orderBy('created_at', 'asc')
                    ->get();
                    
        $commentIds = $comments->pluck('id');
        $userCommentLikes = \App\Models\Like::where('user_id', $user->id)
            ->whereIn('news_comment_id', $commentIds)
            ->pluck('news_comment_id')
            ->toArray();
                    
        $baseUrl = config('app.url');

        $formatted = $comments->map(function($comment) use ($user, $baseUrl, $blockedIds, $userCommentLikes) {
            $replies = \App\Models\NewsCommentReply::where('comment_id', $comment->id)
                ->whereNotIn('user_id', $blockedIds)
                ->with(['user:id,nombre,apellidos,username,foto'])
                ->orderBy('created_at', 'asc')
                ->get();

            $replyIds = $replies->pluck('id');
            $userReplyLikes = \App\Models\Like::where('user_id', $user->id)
                ->whereIn('news_reply_id', $replyIds)
                ->pluck('news_reply_id')
                ->toArray();

            $commentLikesCount = \App\Models\Like::where('news_comment_id', $comment->id)->count();

            return [
                'id' => $comment->id,
                'contenido' => $comment->contenido,
                'created_at' => $comment->created_at->diffForHumans(),
                'likes_count' => $commentLikesCount,
                'user_liked' => in_array($comment->id, $userCommentLikes),
                'replies_count' => $replies->count(),
                'user' => [
                    'id' => $comment->user->id,
                    'nombre' => $comment->user->nombre,
                    'apellidos' => $comment->user->apellidos ?? '',
                    'username' => $comment->user->username,
                    'foto' => $comment->user->foto ? $baseUrl . '/media/file?path=' . $comment->user->foto : null,
                ],
                'replies' => $replies->map(function($reply) use ($user, $baseUrl, $userReplyLikes) {
                    $replyLikesCount = \App\Models\Like::where('news_reply_id', $reply->id)->count();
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

        return response()->json($formatted);
    }

    public function addComment(Request $request, $id)
    {
        $request->validate(['text' => 'required|string|max:1000']);
        $news = News::findOrFail($id);
        $user = Auth::user();

        $comment = \App\Models\NewsComment::create([
            'news_id' => $id,
            'user_id' => $user->id,
            'contenido' => $request->text,
        ]);
        
        $baseUrl = config('app.url');

        $formattedComment = [
            'id' => $comment->id,
            'contenido' => $comment->contenido,
            'created_at' => $comment->created_at->diffForHumans(),
            'replies_count' => 0,
            'likes_count' => 0,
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
        ];

        return response()->json(['message' => 'Comentario creado', 'comment' => $formattedComment], 201);
    }

    public function replyComment(Request $request, $newsId, $commentId)
    {
        $request->validate(['contenido' => 'required|string|max:1000']);
        $user = Auth::user();
        
        $reply = \App\Models\NewsCommentReply::create([
            'comment_id' => $commentId,
            'user_id'    => $user->id,
            'contenido'  => $request->contenido,
        ]);
        
        $baseUrl = config('app.url');
        
        $formattedReply = [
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
        ];
        
        return response()->json(['message' => 'Respuesta enviada', 'reply' => $formattedReply], 201);
    }

    public function deleteComment(Request $request, $newsId, $commentId)
    {
        $comment = \App\Models\NewsComment::where('id', $commentId)->where('news_id', $newsId)->firstOrFail();
        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }
        $comment->delete();
        return response()->json(['message' => 'Comentario eliminado']);
    }

    public function deleteReply(Request $request, $newsId, $commentId, $replyId)
    {
        $reply = \App\Models\NewsCommentReply::where('id', $replyId)->where('comment_id', $commentId)->firstOrFail();
        if ($reply->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }
        $reply->delete();
        return response()->json(['message' => 'Respuesta eliminada']);
    }

    public function likeComment(Request $request, $newsId, $commentId)
    {
        $userId = Auth::id();
        $like = \App\Models\Like::where('user_id', $userId)->where('news_comment_id', $commentId)->first();
        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            \App\Models\Like::create([
                'user_id' => $userId,
                'news_comment_id' => $commentId
            ]);
            $liked = true;
        }
        $likesCount = \App\Models\Like::where('news_comment_id', $commentId)->count();
        return response()->json(['message' => $liked ? 'Me gusta agregado' : 'Me gusta eliminado', 'liked' => $liked, 'likes_count' => $likesCount]);
    }

    public function likeReply(Request $request, $replyId)
    {
        $userId = Auth::id();
        $like = \App\Models\Like::where('user_id', $userId)->where('news_reply_id', $replyId)->first();
        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            \App\Models\Like::create([
                'user_id' => $userId,
                'news_reply_id' => $replyId
            ]);
            $liked = true;
        }
        $likesCount = \App\Models\Like::where('news_reply_id', $replyId)->count();
        return response()->json(['message' => $liked ? 'Me gusta agregado' : 'Me gusta eliminado', 'liked' => $liked, 'likes_count' => $likesCount]);
    }

    public function incrementView(Request $request, $id)
    {
        $news = News::findOrFail($id);
        
        $userId = Auth::id();
        $cacheKey = "view_news_{$id}_user_{$userId}";

        if (!\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            $news->increment('vistas');
            \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addHours(2));
        }

        return response()->json(['message' => 'Vista registrada']);
    }
}




