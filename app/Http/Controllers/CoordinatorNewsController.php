<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\News;
use App\Models\NewsImage;
use App\Models\NewsCommentReply;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CoordinatorNewsController extends Controller
{
    public function index(Request $request)
    {
        $query = News::with('createdBy:id,nombre,apellidos,foto')->orderBy('created_at', 'desc');
        if ($request->has('tipo'))      { $query->where('tipo', $request->tipo); }
        if ($request->has('prioridad')) { $query->orderByRaw("FIELD(prioridad, 'urgente', 'normal')"); }
        if ($request->has('date_from')) { $query->whereDate('created_at', '>=', $request->date_from); }
        return response()->json($query->paginate(15));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipo'       => 'required|in:noticia,anuncio',
            'prioridad'  => 'nullable|in:normal,urgente',
            'titulo'     => 'required|string|max:255',
            'contenido'  => 'required|string',
            'imagenes'   => 'nullable|array|max:20',
            'imagenes.*' => 'image|max:5120',
        ]);

        $user = Auth::user();
        DB::beginTransaction();
        try {
            $news = News::create([
                'created_by'        => $user->id,
                'universidad_id'    => $user->universidad_id ?? 1,
                'tipo'              => $request->tipo,
                'prioridad'         => $request->prioridad ?? 'normal',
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

            DB::commit();
            return response()->json(['message' => 'Noticia creada', 'news' => $news], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $news = News::findOrFail($id);
        if ($news->created_by !== Auth::id()) {
            return response()->json(['error' => 'No autorizado'], 403);
        }
        $news->update($request->except(['imagenes', 'created_by', 'universidad_id']));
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
}
