<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\News;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CoordinatorProfileController extends Controller
{
    /**
     * RF-218: Ver mi perfil de coordinador
     */
    public function show()
    {
        return response()->json([
            'success' => true,
            'data' => Auth::user()
        ]);
    }

    /**
     * RF-219: Editar mi nombre y foto de perfil
     */
    public function update(Request $request)
    {
        $request->validate([
            'nombre' => 'sometimes|string|max:255',
            'apellidos' => 'sometimes|string|max:255',
            'foto' => 'sometimes|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $user = Auth::user();

        if ($request->has('nombre')) $user->nombre = $request->nombre;
        if ($request->has('apellidos')) $user->apellidos = $request->apellidos;

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('profiles', config('filesystems.media_disk', 'public'));
            $user->foto = $path;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Perfil actualizado correctamente',
            'data' => $user
        ]);
    }

    /**
     * RF-220: Ver historial de mis publicaciones
     */
    public function publications(Request $request)
    {
        $userId = Auth::id();
        $perPage = $request->get('per_page', 10);
        
        $events = Event::where('created_by', $userId)
            ->select('id', 'titulo', 'created_at', \DB::raw("'evento' as tipo_publicacion"))
            ->orderBy('created_at', 'desc')
            ->get();
            
        $news = News::where('created_by', $userId)
            ->select('id', 'titulo', 'created_at', \DB::raw("'noticia' as tipo_publicacion"))
            ->orderBy('created_at', 'desc')
            ->get();
            
        // Combinar ambas y ordenar por fecha (en memoria, asumiendo historial manejable)
        $history = $events->concat($news)->sortByDesc('created_at')->values();

        // Paginación manual simple
        $page = $request->get('page', 1);
        $offset = ($page - 1) * $perPage;
        $items = $history->slice($offset, $perPage)->values();

        return response()->json([
            'success' => true,
            'data' => $items,
            'total' => $history->count(),
            'current_page' => (int)$page,
            'per_page' => (int)$perPage
        ]);
    }

    /**
     * RF-221: Cambiar contraseña
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña actual no es correcta'
            ], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Contraseña actualizada correctamente'
        ]);
    }

    /**
     * RF-222: Ver mis notificaciones de coordinador
     */
    public function notifications(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        
        // Asumiendo que Notification usa el standard polimórfico de Laravel o similar
        // Si tienes un modelo custom 'Notification', ajusta la consulta
        $query = Notification::where('user_id', Auth::id());
        
        $notifications = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $notifications
        ]);
    }
}




