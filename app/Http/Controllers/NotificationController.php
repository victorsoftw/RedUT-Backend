<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Listar notificaciones del usuario autenticado (RF-074, 085)
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $notifications = Notification::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 20));

        return response()->json($notifications);
    }

    /**
     * Marcar una notificación específica como leída (RF-089)
     */
    public function markAsRead(Request $request, $id)
    {
        $notification = Notification::where('user_id', Auth::id())->findOrFail($id);
        
        $notification->leida = true;
        $notification->save();

        return response()->json(['message' => 'Notificación marcada como leída']);
    }

    /**
     * Marcar todas las notificaciones como leídas (RF-090)
     */
    public function markAllAsRead(Request $request)
    {
        Notification::where('user_id', Auth::id())
            ->where('leida', false)
            ->update(['leida' => true]);

        return response()->json(['message' => 'Todas las notificaciones marcadas como leídas']);
    }

    /**
     * Eliminar una notificación (opcional para limpieza del usuario)
     */
    public function destroy(Request $request, $id)
    {
        $notification = Notification::where('user_id', Auth::id())->findOrFail($id);
        $notification->delete();

        return response()->json(['message' => 'Notificación eliminada']);
    }

    /**
     * Conteo de notificaciones no leídas (RF-086)
     */
    public function unreadCount(Request $request)
    {
        $count = Notification::where('user_id', Auth::id())
            ->where('leida', false)
            ->get()
            ->unique(function ($item) {
                return $item->tipo . '-' . $item->mensaje . '-' . $item->related_id;
            })
            ->count();

        return response()->json(['unread_count' => $count]);
    }
}




