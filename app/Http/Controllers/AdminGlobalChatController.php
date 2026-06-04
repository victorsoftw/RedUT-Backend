<?php

namespace App\Http\Controllers;

use App\Models\GlobalMessage;
use Illuminate\Http\Request;

class AdminGlobalChatController extends Controller
{
    /**
     * RF-248: Ver mensajes del chat global en tiempo real
     * RF-251: Ver historial de mensajes eliminados del chat
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $search = $request->get('search');
        $chatType = $request->get('chat_type'); // global, universidad
        $status = $request->get('status'); // eliminados, activos, todos

        $query = GlobalMessage::with([
            'user:id,nombre,apellidos,username,email,foto,matricula',
            'media'
        ]);

        if ($status === 'eliminados') {
            $query->onlyTrashed();
        } elseif ($status === 'todos') {
            $query->withTrashed();
        }

        if ($chatType) {
            $query->where('chat_type', $chatType);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('contenido', 'like', "%{$search}%")
                  ->orWhere('id', $search)
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nombre', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%");
                  });
            });
        }

        $messages = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);
    }

    /**
     * RF-249: Ver autor real de mensajes anónimos
     * Muestra el detalle completo de un mensaje del chat
     */
    public function show($id)
    {
        $message = GlobalMessage::withTrashed()->with([
            'user', 
            'user.profile',
            'user.carrera',
            'media',
            'replyTo'
        ])->find($id);

        if (!$message) {
            return response()->json(['success' => false, 'message' => 'Mensaje no encontrado'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $message,
            'autor_real' => $message->user // El admin siempre puede ver el autor real, incluso si is_anonymous es true
        ]);
    }

    /**
     * RF-250: Eliminar mensaje del chat global
     */
    public function destroy($id, Request $request)
    {
        $message = GlobalMessage::withTrashed()->find($id);

        if (!$message) {
            return response()->json(['success' => false, 'message' => 'Mensaje no encontrado'], 404);
        }

        $force = $request->get('force', false);

        if ($force) {
            $message->forceDelete();
            $msg = 'Mensaje eliminado permanentemente';
        } else {
            $message->delete(); // Soft delete
            $msg = 'Mensaje eliminado (papelera)';
        }

        return response()->json([
            'success' => true,
            'message' => $msg
        ]);
    }

    /**
     * Restaurar mensaje eliminado del chat
     */
    public function restore($id)
    {
        $message = GlobalMessage::withTrashed()->find($id);

        if (!$message) {
            return response()->json(['success' => false, 'message' => 'Mensaje no encontrado'], 404);
        }

        $message->restore();

        return response()->json([
            'success' => true,
            'message' => 'Mensaje restaurado exitosamente'
        ]);
    }
}




