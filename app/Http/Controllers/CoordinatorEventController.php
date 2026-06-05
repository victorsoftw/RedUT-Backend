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
        $query = Event::with([
            'createdBy:id,nombre,apellidos,foto,email',
            'images',
            'attachments',
            'reactions' => function($q) use ($userId) {
                $q->where('user_id', $userId);
            }
        ])
        ->withCount('comments')
        ->withCount('reactions')
        ->orderBy('fecha_inicio', 'desc');
        
        if ($request->has('categoria')) { $query->where('categoria', $request->categoria); }
        if ($request->has('estado'))    { $query->where('estado', $request->estado); }
        if ($request->has('created_by')) { $query->where('created_by', $request->created_by); }
        if ($request->has('date_from')) { $query->whereDate('fecha_inicio', '>=', $request->date_from); }
        
        $paginator = $query->paginate(15);
        $paginator->getCollection()->transform(function ($event) {
            $event->comments_count = $event->comments_count ?? 0;
            $event->reactions_total = $event->reactions_count ?? 0;
            $event->user_reaction = $event->reactions->first()?->emoji ?? null;
            unset($event->reactions);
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
                'universidad_id'    => $user->universidad_id ?? 1,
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
                    $path = $imagen->store('events', 'public');
                    if ($index === 0) { $event->update(['imagen_portada' => $path]); }
                    EventImage::create(['event_id' => $event->id, 'imagen_url' => $path, 'orden' => $index]);
                }
            }

            if ($request->hasFile('adjunto')) {
                $pdf = $request->file('adjunto');
                $path = $pdf->store('events/attachments', 'public');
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
            return response()->json(['error' => $e->getMessage()], 500);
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
        $reply = EventCommentReply::create([
            'comment_id' => $commentId,
            'user_id'    => Auth::id(),
            'contenido'  => $request->contenido,
        ]);
        return response()->json(['message' => 'Respuesta enviada', 'reply' => $reply], 201);
    }

    public function react(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $user = Auth::user();
        
        $reaction = $request->input('reaction');
        if (!$reaction) {
            \App\Models\EventReaction::where('event_id', $id)->where('user_id', $user->id)->delete();
            return response()->json(['message' => 'Reacción eliminada']);
        }

        $eventReaction = \App\Models\EventReaction::updateOrCreate(
            ['event_id' => $id, 'user_id' => $user->id],
            ['emoji' => $reaction]
        );
        return response()->json(['message' => 'Reacción guardada', 'reaction' => $eventReaction]);
    }

    public function getComments(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $comments = \App\Models\EventComment::with('user:id,nombre,apellidos,foto')
                    ->where('event_id', $id)
                    ->orderBy('created_at', 'desc')
                    ->get();
        return response()->json($comments);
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

        return response()->json(['message' => 'Comentario creado', 'comment' => $comment], 201);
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




