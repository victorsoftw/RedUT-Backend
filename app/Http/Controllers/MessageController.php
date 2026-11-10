<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageRequest as MsgRequest;
use App\Models\MessageMedia;
use App\Models\User;
use App\Services\ContentFilterService;
use App\Events\UserGeneratedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    /**
     * =============================================
     * 1. CONVERSACIONES (HOME DE MENSAJES)
     * =============================================
     */
    public function conversations()
    {
        try {
            $user = Auth::user();
    
            if ($user->rol_id !== 4 || $user->isGraduated()) {
                return response()->json(['conversations' => []], 403);
            }
    
            $blockedIds = $user->getBlockedUserIds();

        // RF-060: Lista de conversaciones activas
        // RF-056: Ocultar o eliminar si el otro usuario se graduó
        $conversations = Conversation::where(function($q) use ($user) {
                $q->where('user1_id', $user->id)
                  ->orWhere('user2_id', $user->id);
            })
            ->where(function($q) use ($user) {
                $q->whereJsonDoesntContain('deleted_by', $user->id)->orWhereNull('deleted_by');
            })
            ->with(['user1' => function($q){
                $q->select('id','nombre','apellidos','username','foto','fecha_graduacion_esperada');
            }, 'user2' => function($q){
                $q->select('id','nombre','apellidos','username','foto','fecha_graduacion_esperada');
            }, 'lastMessage'])
            ->orderBy('last_message_at', 'desc')
            ->get();

        $baseUrl = config('app.url');

        $activeConversations = [];

        foreach ($conversations as $conv) {
            $otherUser = $conv->getOtherUser($user->id);
            
            // RF-056: Si el otro usuario se gradúa, la conversación "desaparece"
            if (!$otherUser || $otherUser->isGraduated()) {
                continue;
            }

            $lastMsg = $conv->lastMessage;

            // Filtro borrado global / borrado por este usuario
            $isLastMessageVisible = true;
            if ($lastMsg) {
                if ($lastMsg->deleted_for_all_at) $isLastMessageVisible = false;
                if (is_array($lastMsg->deleted_by) && in_array($user->id, $lastMsg->deleted_by)) $isLastMessageVisible = false;
            }
            
            $safeLastMessageAt = null;
            if ($conv->last_message_at) {
                try {
                    $safeLastMessageAt = \Carbon\Carbon::parse($conv->last_message_at)->diffForHumans();
                } catch (\Throwable $e) {}
            }
            $safeUpdatedAt = 'Reciente';
            if ($conv->updated_at) {
                try {
                    $safeUpdatedAt = \Carbon\Carbon::parse($conv->updated_at)->diffForHumans();
                } catch (\Throwable $e) {}
            }

            $safeMsgCreatedAt = '';
            if ($lastMsg && $lastMsg->created_at) {
                try {
                    $safeMsgCreatedAt = \Carbon\Carbon::parse($lastMsg->created_at)->diffForHumans();
                } catch (\Throwable $e) {
                    $safeMsgCreatedAt = 'Reciente';
                }
            }

            $activeConversations[] = [
                'id' => $conv->id,
                'other_user' => [
                    'id' => $otherUser->id,
                    'nombre' => $otherUser->nombre,
                    'apellidos' => $otherUser->apellidos ?? '',
                    'username' => $otherUser->username,
                    'foto' => $otherUser->foto ? $baseUrl . '/media/file?path=' . $otherUser->foto : null,
                ],
                'is_blocked' => in_array($otherUser->id, $blockedIds),
                'last_message' => ($lastMsg && $isLastMessageVisible) ? [
                    'contenido' => $lastMsg->contenido,
                    'tiene_multimedia' => $lastMsg->tiene_multimedia,
                    'created_at' => $safeMsgCreatedAt,
                    'is_mine' => $lastMsg->sender_id === $user->id,
                    'leido' => $lastMsg->leido
                ] : null,
                'unread_count' => $conv->unreadCount($user->id),
                'updated_at' => $safeLastMessageAt ?? $safeUpdatedAt,
                'is_my_pending_request' => false,
                'sent_messages_count' => 0,
            ];

            // Check for pending request
            $pendingReq = \App\Models\MessageRequest::where('sender_id', $user->id)
                ->where('receiver_id', $otherUser->id)
                ->where('status', 'pending')
                ->first();

            if ($pendingReq) {
                $activeConversations[count($activeConversations) - 1]['is_my_pending_request'] = true;
                $activeConversations[count($activeConversations) - 1]['sent_messages_count'] = $pendingReq->messages_count;
            } else {
                $receivedReq = \App\Models\MessageRequest::where('sender_id', $otherUser->id)
                    ->where('receiver_id', $user->id)
                    ->where('status', 'pending')
                    ->first();
                if ($receivedReq) {
                    $activeConversations[count($activeConversations) - 1]['is_request'] = true;
                    $activeConversations[count($activeConversations) - 1]['request_id'] = $receivedReq->id;
                }
            }
        } // <--- CIERRA EL FOREACH AQUI!

        return response()->json(['conversations' => collect($activeConversations)->sortByDesc('updated_at')->values()], 200);
    } catch (\Throwable $e) {
        return response()->json([
            'error'   => 'No se pudieron cargar las conversaciones.',
            'message' => $this->safeError($e),
        ], 500);
    }
}

    /**
     * RF-065: Eliminar conversación completa
     * (Borrado local para el usuario que la elimina visualmente para sí mismo)
     */
    public function deleteConversation($id)
    {
        $user = Auth::user();
        $conversation = Conversation::findOrFail($id);

        if ($conversation->user1_id !== $user->id && $conversation->user2_id !== $user->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // Borrar lógicamente todos los mensajes asociándolo como eliminado por este usuario
        $messages = Message::where('conversation_id', $id)->get();
        foreach ($messages as $msg) {
            $deletedBy = is_array($msg->deleted_by) ? $msg->deleted_by : [];
            if (!in_array($user->id, $deletedBy)) {
                $deletedBy[] = $user->id;
                $msg->deleted_by = $deletedBy;
                $msg->save();
            }
        }

        // Marcar la conversación como eliminada localmente para este usuario
        $convDeletedBy = is_string($conversation->deleted_by) ? json_decode($conversation->deleted_by, true) : (is_array($conversation->deleted_by) ? $conversation->deleted_by : []);
        if (!in_array($user->id, $convDeletedBy)) {
            $convDeletedBy[] = $user->id;
            $conversation->deleted_by = $convDeletedBy;
            $conversation->save();
        }

        return response()->json(['message' => 'Conversación eliminada de tu bandeja']);
    }

    /**
     * =============================================
     * 2. BÚSQUEDAS
     * =============================================
     */
    public function searchUsers(Request $request)
    {
        $user = Auth::user();
        $search = $request->input('search', '');

        $blockedIds = $user->getBlockedUserIds();

        $users = User::where('rol_id', 4)
            ->where('estado', 'activo')
            ->where('id', '!=', $user->id)
            ->whereNotIn('id', $blockedIds)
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
                'foto' => $u->foto ? $baseUrl . '/media/file?path=' . $u->foto : null,
            ];
        });

        return response()->json(['users' => $formatted], 200);
    }

    // RF-062 Buscar dentro de una conversación o en todas
    public function searchMessages(Request $request)
    {
        $user = Auth::user();
        $search = $request->input('search', '');
        $conversationId = $request->input('conversation_id', null);

        if (empty($search)) return response()->json(['messages' => []]);

        $query = Message::where('contenido', 'LIKE', "%{$search}%")
            ->whereNull('deleted_for_all_at') // No traer borrados para todos
            ->where(function($q) use ($user) {
                // Que no esté en los borrados locales del usuario
                $q->whereJsonDoesntContain('deleted_by', $user->id)->orWhereNull('deleted_by');
            });

        if ($conversationId) {
            $query->where('conversation_id', $conversationId);
            
            // Verificar pertenencia
            $conversation = Conversation::find($conversationId);
            if ($conversation && $conversation->user1_id !== $user->id && $conversation->user2_id !== $user->id) {
                return response()->json(['message' => 'No autorizado'], 403);
            }
        } else {
            // Traer mensajes donde estemos en la conversacion
            $myConvs = Conversation::where('user1_id', $user->id)->orWhere('user2_id', $user->id)->pluck('id');
            $query->whereIn('conversation_id', $myConvs);
        }

        $messages = $query->with('sender')->orderBy('created_at', 'desc')->limit(30)->get();

        return response()->json([
            'results' => $messages->map(function($m) {
                return [
                    'id' => $m->id,
                    'conversation_id' => $m->conversation_id,
                    'contenido' => $m->contenido,
                    'sender' => $m->sender->nombre,
                    'created_at' => $m->created_at->format('d/m/Y H:i'),
                ];
            })
        ]);
    }

    /**
     * =============================================
     * 3. LECTURA DE CHAT
     * =============================================
     */
    public function getOrCreateConversation($userId)
    {
        $currentUser = Auth::user();

        if ($currentUser->rol_id !== 4 || $currentUser->isGraduated()) {
            return response()->json(['message' => 'No autorizado / cuenta finalizada'], 403);
        }

        $otherUser = User::findOrFail($userId);
        if ($otherUser->isGraduated()) {
            return response()->json(['message' => 'El usuario se ha graduado y su buzón está inactivo'], 403);
        }

        if ($currentUser->id === $otherUser->id) {
            return response()->json(['message' => 'No puedes chatear contigo mismo'], 400);
        }

        $conversation = Conversation::getOrCreate($currentUser->id, $otherUser->id);
        $baseUrl = config('app.url');

        $isFollowingMutual = \App\Models\Follower::where('follower_id', $currentUser->id)
            ->where('followed_id', $otherUser->id)
            ->exists() &&
            \App\Models\Follower::where('follower_id', $otherUser->id)
            ->where('followed_id', $currentUser->id)
            ->exists();

        $isMyPendingRequest = !$isFollowingMutual;
        $sentMessagesCount = 0;

        if ($isMyPendingRequest) {
            $pendingReq = \App\Models\MessageRequest::where('sender_id', $currentUser->id)
                ->where('receiver_id', $otherUser->id)
                ->where('status', 'pending')
                ->first();

            if ($pendingReq) {
                $sentMessagesCount = $pendingReq->messages_count;
            } else {
                // Check if the OTHER person sent a request to us
                $receivedReq = \App\Models\MessageRequest::where('sender_id', $otherUser->id)
                    ->where('receiver_id', $currentUser->id)
                    ->where('status', 'pending')
                    ->first();
                if ($receivedReq) {
                    $isMyPendingRequest = false; // It's their request, not ours.
                }
            }
        }

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'other_user' => [
                    'id' => $otherUser->id,
                    'nombre' => $otherUser->nombre,
                    'apellidos' => $otherUser->apellidos ?? '',
                    'username' => $otherUser->username,
                    'foto' => $otherUser->foto ? $baseUrl . '/media/file?path=' . $otherUser->foto : null,
                ],
                'is_my_pending_request' => $isMyPendingRequest,
                'sent_messages_count' => $sentMessagesCount,
            ]
        ], 200);
    }

    public function messages($conversationId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4 || $user->isGraduated()) {
            return response()->json(['messages' => []], 403);
        }

        $conversation = Conversation::findOrFail($conversationId);
        if ($conversation->user1_id !== $user->id && $conversation->user2_id !== $user->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // RF-070 Marcar mensajes como leídos
        Message::where('conversation_id', $conversationId)
            ->where('sender_id', '!=', $user->id)
            ->where('leido', false)
            ->update([
                'leido' => true,
                'leido_at' => now(),
            ]);

        $messages = Message::where('conversation_id', $conversationId)
            ->whereNull('deleted_for_all_at') // Ignorar borrados globales cerrados
            ->where(function($q) use ($user) {
                // Ignorar borrados locales cerrados
                $q->whereJsonDoesntContain('deleted_by', $user->id)->orWhereNull('deleted_by');
            })
            ->with(['sender:id,nombre,apellidos,username,foto', 'media', 'replyTo'])
            ->orderBy('created_at', 'asc')
            ->get();

        $baseUrl = config('app.url');

        $formatted = $messages->map(function($msg) use ($user, $baseUrl) {
            return [
                'id' => $msg->id,
                'contenido' => $msg->contenido,
                'tiene_multimedia' => $msg->tiene_multimedia,
                'media' => $msg->media->map(fn($m) => [
                    'id' => $m->id, 'url' => $baseUrl . '/media/file?path=' . $m->file_path, 'type' => $m->type
                ]),
                'is_mine' => $msg->sender_id === $user->id,
                'leido' => $msg->leido, // RF-070 Palomita azul
                'editado' => $msg->editado,
                'created_at' => \Carbon\Carbon::parse($msg->created_at)->toISOString(),
                'created_at_full' => \Carbon\Carbon::parse($msg->created_at)->format('d/m/Y H:i'),
                'reply_to' => $msg->replyTo ? [ // RF-071 Quote
                    'id' => $msg->replyTo->id,
                    'contenido' => $msg->replyTo->contenido,
                    'sender_name' => $msg->replyTo->sender_id == $user->id ? 'Tú' : 'El otro usuario'
                ] : null,
                'sender' => [
                    'id' => $msg->sender->id,
                    'nombre' => $msg->sender->nombre,
                    'foto' => $msg->sender->foto ? $baseUrl . '/media/file?path=' . $msg->sender->foto : null,
                ],
            ];
        });

        return response()->json(['messages' => $formatted], 200);
    }

    /**
     * =============================================
     * 4. ENVÍO DE MENSAJE Y LÓGICA DE REQUESTS
     * =============================================
     */
    public function send(Request $request, $conversationId)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4 || $user->isGraduated()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $request->validate([
            'contenido' => 'nullable|string|max:2000',
            'media' => 'nullable|array|max:4',
            'media.*' => 'file|mimes:jpeg,jpg,png,gif,mp4,mov|max:10240',
            'reply_to_message_id' => 'nullable|exists:messages,id'
        ]);

        if (empty($request->contenido) && !$request->hasFile('media')) {
            return response()->json(['message' => 'Debes enviar texto o archivos multimedia'], 422);
        }

        // RF-066 Filtrar malas palabras
        if (ContentFilterService::containsInappropriateContent($request->contenido)) {
            // Se puede integrar notificar a Admin aquí.
            return response()->json(['message' => 'Mensaje bloqueado: contiene lenguaje inapropiado'], 400);
        }

        $conversation = Conversation::findOrFail($conversationId);
        $otherUserId = $conversation->getOtherUser($user->id)->id;
        $otherUser = User::find($otherUserId);

        if ($conversation->user1_id !== $user->id && $conversation->user2_id !== $user->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // --- Validar si hay bloqueo mutuo ---
        if ($user->hasBlocked($otherUserId) || $user->isBlockedBy($otherUserId)) {
            return response()->json(['message' => 'No puedes enviar mensajes a este usuario.'], 403);
        }

        // --- VALIDACIONES DE REGLAS (RF-057, RF-058, RF-059, RF-073) ---
        $isFriend = $user->isFriendWith($otherUserId);

        // Si NO son amigos, procesamos límites y request
        if (!$isFriend) {
            // RF-073 Ver si el receptor NO acepta directos
            if ($otherUser->profile && !$otherUser->profile->allow_messages_from_all) {
                return response()->json(['message' => 'El usuario solo recibe mensajes de sus contactos'], 403);
            }

            // RF-059: Limitar multimedia
            if ($request->hasFile('media')) {
                return response()->json(['message' => 'No puedes adjuntar archivos a estudiantes que no están en tu red de amigos'], 403);
            }

            // Checar si hay una Request
            $msgReq = MsgRequest::where(function($q) use ($user, $otherUserId) {
                    $q->where('sender_id', $user->id)->where('receiver_id', $otherUserId);
                })->orWhere(function($q) use ($user, $otherUserId) {
                    $q->where('sender_id', $otherUserId)->where('receiver_id', $user->id);
                })->first();

            if (!$msgReq) {
                // Crear nueva petición
                $msgReq = MsgRequest::create([
                    'sender_id' => $user->id,
                    'receiver_id' => $otherUserId,
                    'status' => 'pending',
                    'messages_count' => 1
                ]);

                // RF-080: Notificación de solicitud de mensaje
                event(new UserGeneratedNotification(
                    $otherUserId,
                    'message_request',
                    $user->nombre . ' te ha enviado una solicitud de mensaje.',
                    'message_request',
                    $msgReq->id,
                    ['username' => $user->username, 'sender_id' => $user->id]
                ));

            } else {
                if ($msgReq->status === 'rejected') {
                    return response()->json(['message' => 'No puedes enviar mensajes a este usuario.'], 403);
                }

                if ($msgReq->status === 'pending') {
                    // Si yo envié el request
                    if ($msgReq->sender_id === $user->id) {
                        // RF-057 Max 2 msgs
                        if ($msgReq->messages_count >= 2) {
                            return response()->json(['message' => 'Ya enviaste el límite de 2 mensajes requeridos. Espera a que acepte tu solicitud.'], 403);
                        }
                        $msgReq->increment('messages_count');
                    } else {
                        // Si el otro usuario lo había enviado y yo respondo, se "autoacepta"
                        $msgReq->status = 'accepted';
                        $msgReq->accepted_at = now();
                        $msgReq->save();
                    }
                }
            }
        }

        // ================= CREACIÓN REAL ==================
        // El mensaje y sus archivos se guardan juntos: si un archivo no se puede subir,
        // no queda un mensaje a medias.
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $message = Message::create([
                'conversation_id' => $conversationId,
                'sender_id' => $user->id,
                'contenido' => $request->contenido,
                'reply_to_message_id' => $request->reply_to_message_id,
                'tiene_multimedia' => $request->hasFile('media') ? true : false,
            ]);

            if ($request->hasFile('media')) {
                foreach ($request->file('media') as $file) {
                    $path = $file->store('messages', config('filesystems.media_disk', 'public'));
                    $isImg = in_array($file->getClientOriginalExtension(), ['jpeg','jpg','png','gif','webp']);

                    MessageMedia::create([
                        'message_id' => $message->id,
                        'file_path' => $path,
                        'type' => $isImg ? 'image' : 'video' // RF-059 solo foto/video sin voz
                    ]);
                }
            }

            \Illuminate\Support\Facades\DB::commit();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            report($e);
            return response()->json(['message' => 'No se pudo enviar el archivo. Intenta de nuevo.'], 500);
        }

        $conversation->update([
            'last_message_at' => now(),
            'deleted_by' => null // Restaurar visibilidad para ambos
        ]);

        // RF-079: Notificación de nuevo mensaje (si no es una solicitud recién creada)
        $isNewRequest = isset($msgReq) && $msgReq->status === 'pending' && $msgReq->messages_count === 1;
        if (!$isNewRequest && $otherUserId !== $user->id) {
            event(new UserGeneratedNotification(
                $otherUserId,
                'new_message',
                $user->nombre . ' te ha enviado un mensaje.',
                'message',
                $message->id,
                ['username' => $user->username, 'conversation_id' => $conversationId, 'sender_id' => $user->id]
            ));
        }
        
        return response()->json([
            'message' => 'Enviado correctamente',
            'data' => [
                'id' => $message->id,
                'contenido' => $message->contenido,
                'tiene_multimedia' => $message->tiene_multimedia,
                'is_mine' => true,
                'created_at' => $message->created_at->format('H:i'),
            ]
        ], 201);
    }

    /**
     * RF-064 Editar Mensaje
     */
    public function editMessage(Request $request, $id)
    {
        $user = Auth::user();
        $message = Message::findOrFail($id);

        if ($message->sender_id !== $user->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        if ($message->leido) {
            if (!$message->leido_at) {
                return response()->json(['message' => 'No puedes editar un mensaje que ya fue leído.'], 400);
            }
            
            $leidoAt = \Carbon\Carbon::parse($message->leido_at);
            if ($leidoAt->diffInMinutes(now()) > 10) {
                return response()->json(['message' => 'No puedes editar un mensaje que fue leído hace más de 10 minutos.'], 400);
            }
        }

        $request->validate(['contenido' => 'required|string|max:2000']);
        
        // Si ya fue editado no guardamos "original" de nuevo para no perder el primer raw
        if (!$message->editado) {
            $message->contenido_original = $message->contenido;
            $message->editado = true;
        }

        $message->contenido = $request->contenido;
        $message->editado_at = now();
        $message->save();

        return response()->json(['message' => 'Mensaje editado correctamente', 'new_content' => $message->contenido]);
    }

    /**
     * RF-063 Borrar Mensaje (Local vs Global)
     */
    public function deleteMessage(Request $request, $id)
    {
        $user = Auth::user();
        $message = Message::findOrFail($id);
        
        $action = $request->input('action', 'for_me'); // 'for_all' or 'for_me'

        // Si es for_me:
        if ($action === 'for_me') {
            $deletedBy = is_array($message->deleted_by) ? $message->deleted_by : [];
            if (!in_array($user->id, $deletedBy)) {
                $deletedBy[] = $user->id;
                $message->deleted_by = $deletedBy;
                $message->save();
            }
            return response()->json(['message' => 'Mensaje eliminado para ti']);
        }

        // Si es for_all:
        if ($action === 'for_all') {
            if ($message->sender_id !== $user->id) {
                return response()->json(['message' => 'Solo puedes eliminar para todos los mensajes que has enviado.'], 403);
            }
            // Validar que no haya pasado más de 10 minutos desde que fue leído
            if ($message->leido) {
                if (!$message->leido_at) {
                    return response()->json(['message' => 'No puedes eliminar este mensaje para todos porque ya fue leído.'], 400);
                }
                
                $leidoAt = \Carbon\Carbon::parse($message->leido_at);
                if ($leidoAt->diffInMinutes(now()) > 10) {
                    return response()->json(['message' => 'No puedes eliminar este mensaje para todos porque fue leído hace más de 10 minutos.'], 400);
                }
            }

            $message->deleted_for_all_at = now();
            // Limpieza fisica de media (opcional dependiendo politicas de retencion)
            foreach($message->media as $m) {
                Storage::disk(config('filesystems.media_disk', 'public'))->delete($m->file_path);
            }
            $message->save();

            return response()->json(['message' => 'Mensaje eliminado para todos']);
        }

        return response()->json(['message' => 'Acción inválida'], 400);
    }

    /**
     * =============================================
     * 5. SOLICITUDES DE MENSAJES (RF-058, RF-072)
     * =============================================
     */
    public function getRequests(Request $request)
    {
        $user = Auth::user();

        // Solicitudes recibidas en pending
        $requests = MsgRequest::where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->with(['sender:id,nombre,apellidos,username,foto'])
            ->get();

        $baseUrl = config('app.url');

        $formatted = $requests->map(function($req) use ($baseUrl) {
            return [
                'id' => $req->id,
                'messages_count' => $req->messages_count,
                'sender' => [
                    'id' => $req->sender->id,
                    'nombre' => $req->sender->nombre,
                    'apellidos' => $req->sender->apellidos ?? '',
                    'foto' => $req->sender->foto ? $baseUrl . '/media/file?path=' . $req->sender->foto : null,
                ]
            ];
        });

        return response()->json(['message_requests' => $formatted]);
    }

    public function acceptRequest($id)
    {
        $req = $this->findReceivedRequest($id);
        if (!$req) {
            return response()->json(['message' => 'Esta solicitud ya no está disponible.'], 404);
        }

        $req->status = 'accepted';
        $req->accepted_at = now();
        $req->save();

        return response()->json(['message' => 'Solicitud aceptada. Ahora pueden comunicarse.']);
    }

    public function rejectRequest($id)
    {
        $req = $this->findReceivedRequest($id);
        if (!$req) {
            return response()->json(['message' => 'Esta solicitud ya no está disponible.'], 404);
        }

        $req->status = 'rejected';
        $req->rejected_at = now();
        $req->save();

        return response()->json(['message' => 'Solicitud rechazada.']);
    }

    /**
     * Busca una solicitud de mensaje PENDIENTE que recibió el usuario actual.
     * El chat manda el id de la conversación (antes el servidor lo buscaba como id de
     * solicitud y respondía 404, y "Aceptar" no hacía nada). Se acepta cualquiera de los dos:
     * primero como id de solicitud, si no, como id de conversación.
     */
    private function findReceivedRequest($id): ?MsgRequest
    {
        $user = Auth::user();

        $req = MsgRequest::where('id', $id)
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->first();
        if ($req) {
            return $req;
        }

        $conversation = Conversation::find($id);
        if (!$conversation || ((int) $conversation->user1_id !== (int) $user->id && (int) $conversation->user2_id !== (int) $user->id)) {
            return null;
        }
        $otherId = (int) $conversation->user1_id === (int) $user->id ? $conversation->user2_id : $conversation->user1_id;

        return MsgRequest::where('sender_id', $otherId)
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->first();
    }

}




