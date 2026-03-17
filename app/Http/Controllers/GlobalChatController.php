<?php

namespace App\Http\Controllers;

use App\Models\GlobalMessage;
use App\Models\GlobalMessageReaction;
use App\Models\AnonymousMessageQuota;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GlobalChatController extends Controller
{
    /**
     * RF-134, RF-139: Ver mensajes del chat global o universitario
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $chatType = $request->input('chat_type', 'universidad'); // 'universidad' o 'global'
        
        $query = GlobalMessage::where('chat_type', $chatType);

        // Si es chat universitario
        if ($chatType === 'universidad') {
            $universidadId = $request->input('universidad_id', $user->universidad_id);
            
            $query->where('universidad_id', $universidadId);
            
            // RF-145: Solo últimas 48h para otras UTs (no UTC)
            $UTC_ID = 1; // ID de UTC
            if ($universidadId != $UTC_ID) {
                $query->where('created_at', '>=', now()->subHours(48));
            }
            // Para UTC: sin límite de tiempo (historial infinito)
        }
        // Para Chat Global: sin límite de tiempo (historial infinito)

        $limit = $request->input('limit', 50);
        $beforeId = $request->input('before_id'); // Para scroll infinito

        if ($beforeId) {
            $query->where('id', '<', $beforeId);
        }

        $messages = $query->notModerated()
            ->with([
                'user:id,nombre,username,foto',
                'replyTo',
                'reactions'
            ])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        $baseUrl = config('app.url');
        $userId = Auth::id();

        $formatted = $messages->map(function($msg) use ($baseUrl, $userId) {
            return [
                'id' => $msg->id,
                'contenido' => $msg->contenido,
                'is_anonymous' => $msg->is_anonymous,
                'user' => [
                    'id' => $msg->user?->id,
                    'nombre' => $msg->getUserDisplayName(),
                    'username' => $msg->getUserDisplayUsername(),
                    'foto' => $msg->user?->foto ? $baseUrl . '/storage/' . $msg->user->foto : null,
                    'is_deleted' => $msg->isUserDeleted(), // RF-147
                ],
                'reply_to' => $msg->replyTo ? [
                    'id' => $msg->replyTo->id,
                    'contenido' => substr($msg->replyTo->contenido, 0, 50) . '...',
                    'user' => $msg->replyTo->getUserDisplayName(),
                ] : null,
                'reactions' => $msg->reactions->groupBy('emoji')->map(function($group) {
                    return [
                        'emoji' => $group->first()->emoji,
                        'count' => $group->count(),
                    ];
                })->values(),
                'user_reacted' => $msg->hasReactionFrom($userId),
                'user_reaction' => $msg->getUserReaction($userId)?->emoji,
                'is_mine' => !$msg->is_anonymous && $msg->user_id === $userId,
                'created_at' => $msg->created_at->format('H:i'),
                'created_at_full' => $msg->created_at->format('d/m/Y H:i'),
            ];
        });

        return response()->json(['messages' => $formatted], 200);
    }

    /**
     * RF-135: Enviar mensaje en chat global o universitario
     * RF-138: Responder/citar mensaje
     */
    public function send(Request $request)
    {
        $request->validate([
            'contenido' => 'required|string|max:500',
            'chat_type' => 'required|in:universidad,global',
            'universidad_id' => 'required_if:chat_type,universidad|exists:universidades,id',
            'reply_to_message_id' => 'nullable|exists:global_messages,id',
        ]);

        // RF-142: Moderación básica
        $contenido = $request->contenido;
        $palabrasProhibidas = [
            'spam', 'puto', 'puta', 'pendejo', 'idiota', 'estúpido',
            'mierda', 'verga', 'chingar', 'pinche'
        ];
        
        $moderado = false;
        foreach ($palabrasProhibidas as $word) {
            if (stripos($contenido, $word) !== false) {
                return response()->json([
                    'error' => 'Contenido inapropiado detectado. Por favor, cuida tu lenguaje.'
                ], 422);
            }
        }

        $message = GlobalMessage::create([
            'user_id' => Auth::id(),
            'chat_type' => $request->chat_type,
            'universidad_id' => $request->universidad_id,
            'contenido' => $contenido,
            'is_anonymous' => false,
            'reply_to_message_id' => $request->reply_to_message_id,
        ]);

        $message->load(['user:id,nombre,username,foto', 'replyTo']);

        $baseUrl = config('app.url');

        return response()->json([
            'message' => [
                'id' => $message->id,
                'contenido' => $message->contenido,
                'is_anonymous' => false,
                'user' => [
                    'id' => $message->user->id,
                    'nombre' => $message->user->nombre,
                    'username' => $message->user->username,
                    'foto' => $message->user->foto ? $baseUrl . '/storage/' . $message->user->foto : null,
                    'is_deleted' => false,
                ],
                'reply_to' => $message->replyTo ? [
                    'id' => $message->replyTo->id,
                    'contenido' => substr($message->replyTo->contenido, 0, 50) . '...',
                    'user' => $message->replyTo->getUserDisplayName(),
                ] : null,
                'created_at' => $message->created_at->format('H:i'),
            ]
        ], 201);
    }

    /**
     * RF-136: Enviar 1 mensaje anónimo por día
     */
    public function sendAnonymous(Request $request)
    {
        $request->validate([
            'contenido' => 'required|string|max:500',
            'chat_type' => 'required|in:universidad,global',
            'universidad_id' => 'required_if:chat_type,universidad|exists:universidades,id',
        ]);

        $userId = Auth::id();

        // Verificar cuota
        if (!AnonymousMessageQuota::canSendAnonymousToday($userId)) {
            return response()->json([
                'error' => 'Ya enviaste tu mensaje anónimo de hoy. Podrás enviar otro mañana.'
            ], 422);
        }

        // Moderación
        $contenido = $request->contenido;
        $palabrasProhibidas = [
            'spam', 'puto', 'puta', 'pendejo', 'idiota', 'estúpido',
            'mierda', 'verga', 'chingar', 'pinche'
        ];

        foreach ($palabrasProhibidas as $word) {
            if (stripos($contenido, $word) !== false) {
                return response()->json([
                    'error' => 'Contenido inapropiado detectado. Por favor, cuida tu lenguaje.'
                ], 422);
            }
        }

        $message = GlobalMessage::create([
            'user_id' => null, // NULL para anónimo
            'chat_type' => $request->chat_type,
            'universidad_id' => $request->universidad_id,
            'contenido' => $contenido,
            'is_anonymous' => true,
        ]);

        // Incrementar contador
        AnonymousMessageQuota::incrementToday($userId);

        return response()->json([
            'message' => [
                'id' => $message->id,
                'contenido' => $message->contenido,
                'is_anonymous' => true,
                'user' => [
                    'nombre' => 'Anónimo',
                    'username' => 'anonimo',
                    'foto' => null,
                    'is_deleted' => false,
                ],
                'created_at' => $message->created_at->format('H:i'),
            ],
            'remaining_today' => 0,
        ], 201);
    }

    /**
     * RF-137: Reaccionar a mensaje
     */
    public function react(Request $request, $messageId)
    {
        $request->validate([
            'emoji' => 'required|string|max:10',
        ]);

        $message = GlobalMessage::findOrFail($messageId);
        $userId = Auth::id();

        // Eliminar reacción anterior si existe
        GlobalMessageReaction::where('global_message_id', $messageId)
            ->where('user_id', $userId)
            ->delete();

        // Crear nueva reacción
        $reaction = GlobalMessageReaction::create([
            'global_message_id' => $messageId,
            'user_id' => $userId,
            'emoji' => $request->emoji,
        ]);

        return response()->json([
            'message' => 'Reacción guardada',
            'reaction' => $reaction
        ], 201);
    }

    /**
     * Quitar reacción
     */
    public function unreact($messageId)
    {
        GlobalMessageReaction::where('global_message_id', $messageId)
            ->where('user_id', Auth::id())
            ->delete();

        return response()->json(['message' => 'Reacción eliminada'], 200);
    }

    /**
     * RF-141: Ver contador de usuarios conectados
     */
    public function onlineUsers()
    {
        $count = User::where('rol_id', 3)
            ->where('is_online', true)
            ->where('last_seen_at', '>=', now()->subMinutes(5))
            ->count();

        return response()->json(['online_users' => $count], 200);
    }

    /**
     * Verificar si puede enviar mensaje anónimo hoy
     */
    public function checkAnonymousQuota()
    {
        $canSend = AnonymousMessageQuota::canSendAnonymousToday(Auth::id());

        return response()->json([
            'can_send' => $canSend,
            'remaining' => $canSend ? 1 : 0,
        ], 200);
    }
}