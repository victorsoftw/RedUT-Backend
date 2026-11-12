<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\EventImage;
use App\Models\EventAttachment;
use App\Models\EventCommentReply;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Jobs\NotifyNewPublication;

class CoordinatorEventController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $blockedIds = Auth::user()->getBlockedUserIds();
        $query = Event::with([
            'createdBy:id,nombre,apellidos,foto,email',
            'images',
            'attachments',
            'reactions'
        ])
        ->whereNotIn('created_by', $blockedIds)
        ->where('universidad_id', Auth::user()->universidadActualId()) // eventos solo de su universidad
        ->withCount('comments')
        ->withCount('reactions')
        ->orderBy('fecha_inicio', 'desc');
        
        if ($request->has('categoria')) { $query->where('categoria', $request->categoria); }
        if ($request->has('estado'))    { $query->where('estado', $request->estado); }
        if ($request->has('created_by')) { $query->where('created_by', $request->created_by); }
        if ($request->has('date_from')) { $query->whereDate('fecha_inicio', '>=', $request->date_from); }
        
        $paginator = $query->paginate(15);
        
        $eventIds = $paginator->pluck('id');
        $repliesCount = DB::table('event_comment_replies')
            ->join('event_comments', 'event_comment_replies.comment_id', '=', 'event_comments.id')
            ->select('event_comments.event_id', DB::raw('COUNT(*) as total'))
            ->whereIn('event_comments.event_id', $eventIds)
            ->whereNull('event_comment_replies.deleted_at')
            ->whereNull('event_comments.deleted_at')
            ->groupBy('event_comments.event_id')
            ->pluck('total', 'event_id');

        $paginator->getCollection()->transform(function ($event) use ($userId, $repliesCount) {
            $baseCommentsCount = $event->comments_count ?? 0;
            $replyCount = $repliesCount[$event->id] ?? 0;
            
            $event->comments_count = $baseCommentsCount + $replyCount;
            $event->reactions_total = $event->reactions_count ?? 0;
            $event->reactions_grouped = $event->reactions->groupBy('emoji')->map->count();
            $event->user_reaction = $event->reactions->where('user_id', $userId)->first()?->emoji ?? null;
            
            $event->unsetRelation('reactions');
            $event->reactions = $event->reactions_grouped;
            return $event;
        });
        
        return response()->json($paginator);
    }

    public function store(Request $request)
    {
        $request->validate([
            'titulo'       => 'required|string|max:255',
            'descripcion'  => 'required|string',
            'lugar'        => 'nullable|string|max:255',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'nullable|date|after_or_equal:fecha_inicio',
            'categoria'    => 'required|in:academico,cultural,deportivo,social',
            'imagenes'     => 'nullable|array|max:20',
            'imagenes.*'   => 'image|max:5120',
            'adjunto'      => 'nullable|file|mimes:pdf|max:20480',
        ]);

        $user = Auth::user();
        DB::beginTransaction();
        try {
            $event = Event::create([
                'created_by'        => $user->id,
                'universidad_id'    => $user->universidadActualId(),
                'titulo'            => $request->titulo,
                'descripcion'       => $request->descripcion,
                'lugar'             => $request->lugar,
                'fecha_inicio'      => $request->fecha_inicio,
                'fecha_fin'         => $request->fecha_fin ?? $request->fecha_inicio,
                'categoria'         => strtolower($request->categoria),
                'publicado'         => true,
                'fecha_publicacion'  => now(),
            ]);

            if ($request->hasFile('imagenes')) {
                foreach ($request->file('imagenes') as $index => $imagen) {
                    $path = $imagen->store('events', config('filesystems.media_disk', 'public'));
                    if ($index === 0) { $event->update(['imagen_portada' => $path]); }
                    EventImage::create(['event_id' => $event->id, 'imagen_url' => $path, 'orden' => $index]);
                }
            }

            if ($request->hasFile('adjunto')) {
                $pdf = $request->file('adjunto');
                $path = $pdf->store('events/attachments', config('filesystems.media_disk', 'public'));
                EventAttachment::create([
                    'event_id'       => $event->id,
                    'archivo_url'    => $path,
                    'nombre_archivo' => $pdf->getClientOriginalName(),
                    'tipo_archivo'   => 'pdf',
                    'tamano_mb'      => round($pdf->getSize() / 1048576, 2),
                ]);
            }

            DB::commit();
            $event->load(['images', 'attachments']);
            
            // Despachar notificación
            NotifyNewPublication::dispatch('event', $event->id, $event->titulo);
            
            return response()->json(['message' => 'Evento creado', 'event' => $event], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating event: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'No se pudo guardar el evento (las imágenes no se subieron). Intenta de nuevo.', 'error' => $this->safeError($e)], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        if ($event->created_by !== Auth::id()) {
            return response()->json(['error' => 'No autorizado'], 403);
        }
        $event->update($request->except(['imagenes', 'adjunto', 'created_by', 'universidad_id']));
        return response()->json(['message' => 'Evento actualizado', 'event' => $event]);
    }

    public function destroy($id)
    {
        $event = Event::findOrFail($id);
        if ($event->created_by !== Auth::id()) {
            return response()->json(['error' => 'No autorizado'], 403);
        }
        $event->delete();
        return response()->json(['message' => 'Evento eliminado']);
    }

    public function replyComment(Request $request, $eventId, $commentId)
    {
        $request->validate(['contenido' => 'required|string|max:1000']);
        $user = Auth::user();
        
        $reply = EventCommentReply::create([
            'comment_id' => $commentId,
            'user_id'    => $user->id,
            'contenido'  => $request->contenido,
        ]);
        
        $baseUrl = config('app.url');
        
        $formattedReply = [
            'id' => $reply->id,
            'contenido' => $reply->contenido,
            'created_at' => $reply->created_at->diffForHumans(),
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

    public function react(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $user = Auth::user();
        
        $reaction = $request->input('reaction');
        if (!$reaction) {
            \App\Models\EventReaction::where('event_id', $id)->where('user_id', $user->id)->delete();
            $message = 'Reacción eliminada';
            $reactionEmoji = null;
        } else {
            $eventReaction = \App\Models\EventReaction::updateOrCreate(
                ['event_id' => $id, 'user_id' => $user->id],
                ['emoji' => $reaction]
            );
            $message = 'Reacción guardada';
            $reactionEmoji = $eventReaction->emoji;
        }

        // Calculate stats
        $reactionStats = DB::table('event_reactions')
            ->select('emoji', DB::raw('COUNT(*) as count'))
            ->where('event_id', $id)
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

        $event = \App\Models\Event::findOrFail($id);

        $reactions = \App\Models\EventReaction::with(['user.profile', 'user.carrera'])
            ->where('event_id', $id)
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

    public function deleteComment(Request $request, $eventId, $commentId)
    {
        $comment = \App\Models\EventComment::where('id', $commentId)->where('event_id', $eventId)->firstOrFail();
        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }
        $comment->delete();
        return response()->json(['message' => 'Comentario eliminado']);
    }

    public function deleteReply(Request $request, $eventId, $commentId, $replyId)
    {
        $reply = \App\Models\EventCommentReply::where('id', $replyId)->where('comment_id', $commentId)->firstOrFail();
        if ($reply->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }
        $reply->delete();
        return response()->json(['message' => 'Respuesta eliminada']);
    }

    public function likeComment(Request $request, $eventId, $commentId)
    {
        $userId = Auth::id();
        $like = \App\Models\Like::where('user_id', $userId)->where('event_comment_id', $commentId)->first();
        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            \App\Models\Like::create([
                'user_id' => $userId,
                'event_comment_id' => $commentId
            ]);
            $liked = true;
        }
        $likesCount = \App\Models\Like::where('event_comment_id', $commentId)->count();
        return response()->json(['message' => $liked ? 'Me gusta agregado' : 'Me gusta eliminado', 'liked' => $liked, 'likes_count' => $likesCount]);
    }

    public function likeReply(Request $request, $replyId)
    {
        $userId = Auth::id();
        $like = \App\Models\Like::where('user_id', $userId)->where('event_reply_id', $replyId)->first();
        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            \App\Models\Like::create([
                'user_id' => $userId,
                'event_reply_id' => $replyId
            ]);
            $liked = true;
        }
        $likesCount = \App\Models\Like::where('event_reply_id', $replyId)->count();
        return response()->json(['message' => $liked ? 'Me gusta agregado' : 'Me gusta eliminado', 'liked' => $liked, 'likes_count' => $likesCount]);
    }

    public function getComments(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $user = Auth::user();
        $blockedIds = $user->getBlockedUserIds();

        $comments = \App\Models\EventComment::with('user:id,nombre,apellidos,username,foto')
                    ->where('event_id', $id)
                    ->whereNotIn('user_id', $blockedIds)
                    ->orderBy('created_at', 'asc')
                    ->get();
                    
        $commentIds = $comments->pluck('id');
        $userCommentLikes = \App\Models\Like::where('user_id', $user->id)
            ->whereIn('event_comment_id', $commentIds)
            ->pluck('event_comment_id')
            ->toArray();
                    
        $baseUrl = config('app.url');

        $formatted = $comments->map(function($comment) use ($user, $baseUrl, $blockedIds, $userCommentLikes) {
            $replies = \App\Models\EventCommentReply::where('comment_id', $comment->id)
                ->whereNotIn('user_id', $blockedIds)
                ->with(['user:id,nombre,apellidos,username,foto'])
                ->orderBy('created_at', 'asc')
                ->get();

            $replyIds = $replies->pluck('id');
            $userReplyLikes = \App\Models\Like::where('user_id', $user->id)
                ->whereIn('event_reply_id', $replyIds)
                ->pluck('event_reply_id')
                ->toArray();

            $commentLikesCount = \App\Models\Like::where('event_comment_id', $comment->id)->count();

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
                    $replyLikesCount = \App\Models\Like::where('event_reply_id', $reply->id)->count();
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
        $event = Event::findOrFail($id);
        $user = Auth::user();

        $comment = \App\Models\EventComment::create([
            'event_id' => $id,
            'user_id' => $user->id,
            'contenido' => $request->text,
        ]);
        
        $baseUrl = config('app.url');

        $formattedComment = [
            'id' => $comment->id,
            'contenido' => $comment->contenido,
            'created_at' => $comment->created_at->diffForHumans(),
            'replies_count' => 0,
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

    public function attend(Request $request, $id)
    {
        return response()->json(['message' => 'Asistencia registrada']);
    }

    public function incrementView(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        
        $userId = Auth::id();
        $cacheKey = "view_event_{$id}_user_{$userId}";

        if (!\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            $event->increment('vistas');
            \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addHours(2));
        }

        return response()->json(['message' => 'Vista registrada']);
    }
}




