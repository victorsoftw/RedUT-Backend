<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    /**
     * Listar conversaciones del usuario
     */
    public function conversations()
    {
        $user = Auth::user();

        if ($user->rol_id !== 3) {
            return response()->json(['conversations' => []], 403);
        }

        $conversations = Conversation::where('user1_id', $user->id)
            ->orWhere('user2_id', $user->id)
            ->with(['user1:id,nombre,apellidos,username,foto', 'user2:id,nombre,apellidos,username,foto', 'lastMessage'])
            ->orderBy('last_message_at', 'desc')
            ->get();

        $baseUrl = config('app.url');

        $formatted = $conversations->map(function($conv) use ($user, $baseUrl) {
            $otherUser = $conv->getOtherUser($user->id);
            $lastMsg = $conv->lastMessage;

            return [
                'id' => $conv->id,
                'other_user' => [
                    'id' => $otherUser->id,
                    'nombre' => $otherUser->nombre,
                    'apellidos' => $otherUser->apellidos ?? '',
                    'username' => $otherUser->username,
                    'foto' => $otherUser->foto ? $baseUrl . '/storage/' . $otherUser->foto : null,
                ],
                'last_message' => $lastMsg ? [
                    'contenido' => $lastMsg->contenido,
                    'created_at' => $lastMsg->created_at->diffForHumans(),
                    'is_mine' => $lastMsg->sender_id === $user->id,
                ] : null,
                'unread_count' => $conv->unreadCount($user->id),
                'updated_at' => $conv->last_message_at?->diffForHumans() ?? $conv->updated_at->diffForHumans(),
            ];
        });

        return response()->json(['conversations' => $formatted], 200);
    }

    /**
     * Obtener o crear conversación con un usuario
     */
    public function getOrCreateConversation($userId)
    {
        $currentUser = Auth::user();

        if ($currentUser->rol_id !== 3) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $otherUser = User::findOrFail($userId);

        if ($otherUser->rol_id !== 3) {
            return response()->json(['message' => 'Solo puedes chatear con estudiantes'], 403);
        }

        if ($currentUser->id === $otherUser->id) {
            return response()->json(['message' => 'No puedes chatear contigo mismo'], 400);
        }

        //Usar método del modelo (ya maneja el ordenamiento)
        $conversation = Conversation::getOrCreate($currentUser->id, $otherUser->id);

        $baseUrl = config('app.url');

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'other_user' => [
                    'id' => $otherUser->id,
                    'nombre' => $otherUser->nombre,
                    'apellidos' => $otherUser->apellidos ?? '',
                    'username' => $otherUser->username,
                    'foto' => $otherUser->foto ? $baseUrl . '/storage/' . $otherUser->foto : null,
                ],
            ]
        ], 200);
    }

    /**
     * Obtener mensajes de una conversación
     */
    public function messages($conversationId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 3) {
            return response()->json(['messages' => []], 403);
        }

        $conversation = Conversation::findOrFail($conversationId);

        // Verificar que el usuario pertenece a la conversación
        if ($conversation->user1_id !== $user->id && $conversation->user2_id !== $user->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $messages = Message::where('conversation_id', $conversationId)
            ->with('sender:id,nombre,apellidos,username,foto')
            ->orderBy('created_at', 'asc')
            ->get();

        // Marcar mensajes como leídos
        Message::where('conversation_id', $conversationId)
            ->where('sender_id', '!=', $user->id)
            ->where('leido', false)
            ->update([
                'leido' => true,
                'leido_at' => now(),
            ]);

        $baseUrl = config('app.url');

        $formatted = $messages->map(function($msg) use ($user, $baseUrl) {
            return [
                'id' => $msg->id,
                'contenido' => $msg->contenido,
                'is_mine' => $msg->sender_id === $user->id,
                'leido' => $msg->leido,
                'created_at' => $msg->created_at->format('H:i'),
                'created_at_full' => $msg->created_at->format('d/m/Y H:i'),
                'sender' => [
                    'id' => $msg->sender->id,
                    'nombre' => $msg->sender->nombre,
                    'foto' => $msg->sender->foto ? $baseUrl . '/storage/' . $msg->sender->foto : null,
                ],
            ];
        });

        return response()->json(['messages' => $formatted], 200);
    }

    /**
     * Enviar mensaje
     */
    public function send(Request $request, $conversationId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 3) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $request->validate([
            'contenido' => 'required|string|max:2000',
        ]);

        $conversation = Conversation::findOrFail($conversationId);

        // Verificar que el usuario pertenece a la conversación
        if ($conversation->user1_id !== $user->id && $conversation->user2_id !== $user->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $message = Message::create([
            'conversation_id' => $conversationId,
            'sender_id' => $user->id,
            'contenido' => $request->contenido,
        ]);

        // Actualizar last_message_at
        $conversation->update(['last_message_at' => now()]);

        $message->load('sender');
        $baseUrl = config('app.url');

        return response()->json([
            'message' => [
                'id' => $message->id,
                'contenido' => $message->contenido,
                'is_mine' => true,
                'leido' => false,
                'created_at' => $message->created_at->format('H:i'),
                'created_at_full' => $message->created_at->format('d/m/Y H:i'),
                'sender' => [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'foto' => $user->foto ? $baseUrl . '/storage/' . $user->foto : null,
                ],
            ]
        ], 201);
    }

    /**
     * Buscar usuarios para iniciar chat
     */
    public function searchUsers(Request $request)
    {
        $user = Auth::user();

        if ($user->rol_id !== 3) {
            return response()->json(['users' => []], 403);
        }

        $search = $request->input('search', '');

        $users = User::where('rol_id', 3)
            ->where('estado', 'activo')
            ->where('id', '!=', $user->id)
            ->where(function($q) use ($search) {
                $q->where('nombre', 'LIKE', "%{$search}%")
                  ->orWhere('apellidos', 'LIKE', "%{$search}%")
                  ->orWhere('username', 'LIKE', "%{$search}%");
            })
            ->limit(20)
            ->get(['id', 'nombre', 'apellidos', 'username', 'foto']);

        $baseUrl = config('app.url');

        $formatted = $users->map(function($u) use ($baseUrl) {
            return [
                'id' => $u->id,
                'nombre' => $u->nombre,
                'apellidos' => $u->apellidos ?? '',
                'username' => $u->username,
                'foto' => $u->foto ? $baseUrl . '/storage/' . $u->foto : null,
            ];
        });

        return response()->json(['users' => $formatted], 200);
    }
}