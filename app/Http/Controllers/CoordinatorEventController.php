<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\EventImage;
use App\Models\EventCommentReply;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CoordinatorEventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::with('createdBy:id,nombre,apellidos,foto')->orderBy('fecha_inicio', 'desc');
        if ($request->has('categoria')) { $query->where('categoria', $request->categoria); }
        if ($request->has('estado'))    { $query->where('estado', $request->estado); }
        if ($request->has('created_by')) { $query->where('created_by', $request->created_by); }
        if ($request->has('date_from')) { $query->whereDate('fecha_inicio', '>=', $request->date_from); }
        return response()->json($query->paginate(15));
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
                'fecha_fin'         => $request->fecha_fin,
                'categoria'         => $request->categoria,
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

            DB::commit();
            return response()->json(['message' => 'Evento creado', 'event' => $event], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        if ($event->created_by !== Auth::id()) {
            return response()->json(['error' => 'No autorizado'], 403);
        }
        $event->update($request->except(['imagenes', 'created_by', 'universidad_id']));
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
}
