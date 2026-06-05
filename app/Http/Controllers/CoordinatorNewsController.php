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
            'reactions' => function($q) use ($userId) {
                $q->where('user_id', $userId);
            }
        ])
        ->withCount('comments')
        ->withCount('reactions')
        ->orderBy('created_at', 'desc');
        
        if ($request->has('tipo'))      { $query->where('tipo', $request->tipo); }
        if ($request->has('date_from')) { $query->whereDate('created_at', '>=', $request->date_from); }
        
        $paginator = $query->paginate(15);
        $paginator->getCollection()->transform(function ($news) {
            $news->comments_count = $news->comments_count ?? 0;
            $news->reactions_total = $news->reactions_count ?? 0;
            $news->user_reaction = $news->reactions->first()?->emoji ?? null;
            unset($news->reactions);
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
                'universidad_id'    => $user->universidad_id ?? 1,
                'tipo'              => $request->tipo,
                'titulo'            => $request->titulo,
                'contenido'         => $request->contenido,
                'publicado'         => true,
                'fecha_publicacion' => now(),
            ]);

            if ($request->hasFile('imagenes')) {
                foreach ($request->file('imagenes') as $index => $imagen) {
                    $path = $imagen->store('news', 'public');
                    if ($index === 0) { $news->update(['imagen_portada' => $path]); }
                    NewsImage::create(['news_id' => $news->id, 'imagen_url' => $path, 'orden' => $index]);
                }
            }

            if ($request->hasFile('adjunto')) {
                $pdf = $request->file('adjunto');
                $path = $pdf->store('news/attachments', 'public');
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
            return response()->json(['error' => $e->getMessage()], 500);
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

    public function replyComment(Request $request, $newsId, $commentId)
    {
        $request->validate(['contenido' => 'required|string|max:1000']);
        $reply = NewsCommentReply::create([
            'comment_id' => $commentId,
            'user_id'    => Auth::id(),
            'contenido'  => $request->contenido,
        ]);
        return response()->json(['message' => 'Respuesta enviada', 'reply' => $reply], 201);
    }

    public function react(Request $request, $id)
    {
        $news = News::findOrFail($id);
        $user = Auth::user();
        
        $reaction = $request->input('reaction');
        if (!$reaction) {
            \App\Models\NewsReaction::where('news_id', $id)->where('user_id', $user->id)->delete();
            return response()->json(['message' => 'Reacción eliminada']);
        }

        $newsReaction = \App\Models\NewsReaction::updateOrCreate(
            ['news_id' => $id, 'user_id' => $user->id],
            ['emoji' => $reaction]
        );
        return response()->json(['message' => 'Reacción guardada', 'reaction' => $newsReaction]);
    }

    public function getComments(Request $request, $id)
    {
        $news = News::findOrFail($id);
        $comments = \App\Models\NewsComment::with('user:id,nombre,apellidos,foto')
                    ->where('news_id', $id)
                    ->orderBy('created_at', 'desc')
                    ->get();
        return response()->json($comments);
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

        return response()->json(['message' => 'Comentario creado', 'comment' => $comment], 201);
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




