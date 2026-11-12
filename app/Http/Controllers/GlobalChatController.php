<?php

namespace App\Http\Controllers;

use App\Models\GlobalMessage;
use App\Services\ContentFilterService;
use App\Models\GlobalMessageReaction;
use App\Models\GlobalMessageQuota;
use App\Models\User;
use App\Events\GlobalMessageSent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GlobalChatController extends Controller
{
    private function formatMessages($messages, $userId, $baseUrl)
    {
        return $messages->map(function($msg) use ($baseUrl, $userId) {
            return [
                'id' => $msg->id,
                'sender_id' => $msg->is_anonymous ? null : $msg->user_id,
                'text' => $msg->contenido,
                'contenido' => $msg->contenido,
                'is_anonymous' => $msg->is_anonymous,
                'sender' => [
                    'id' => $msg->is_anonymous ? null : $msg->user?->id,
                    'nombre' => $msg->getUserDisplayName(),
                    'username' => $msg->getUserDisplayUsername(),
                    'foto' => $msg->is_anonymous ? null : ($msg->user?->foto ? $baseUrl . '/media/file?path=' . $msg->user->foto : null),
                    'is_deleted' => $msg->is_anonymous ? false : $msg->isUserDeleted(),
                    'is_egresado' => $msg->is_anonymous ? false : $msg->is_egresado,
                    // En el chat general (todas las UTs) se muestra de qué universidad es
                    'universidad' => $msg->is_anonymous ? null : ($msg->user ? \App\Models\Universidad::nombreCortoDe($msg->user->universidad_id) : null),
                ],
                'reply_to' => $msg->replyTo ? [
                    'id' => $msg->replyTo->id,
                    'text' => substr($msg->replyTo->contenido, 0, 50) . '...',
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
                // El frontend usa 'utc' para el chat de su universidad y 'global' para el nacional
                'scope' => $msg->chat_type === 'global' ? 'global' : 'utc',
                'universidad_id' => $msg->universidad_id,
                'created_at' => $msg->created_at->toISOString(),
                'created_at_full' => $msg->created_at->format('d/m/Y H:i'),
            ];
        });
    }

    /**
     * RF-151, RF-152: Historial infinito de Chat Nacional
     */
    public function fetchGlobal(Request $request)
    {
        $limit = $request->input('limit', 50);
        $beforeId = $request->input('before_id'); 

        $user = Auth::user();
        $blockedIds = $user ? $user->getBlockedUserIds() : [];

        $query = GlobalMessage::global()->notModerated()
            ->where(fn($q) => $q->whereNotIn('user_id', $blockedIds)->orWhereNull('user_id'));
        if ($beforeId) {
            $query->where('id', '<', $beforeId);
        }

        $messages = $query->with(['user:id,nombre,username,foto,estado,universidad_id', 'replyTo', 'reactions'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        $formatted = $this->formatMessages($messages, Auth::id(), config('app.url'));
        return response()->json(['messages' => $formatted], 200);
    }

    /**
     * RF-147: Historial infinito del chat de MI universidad
     * (la ruta se llama /utc por compatibilidad; cada estudiante ve el chat de su propia UT)
     */
    public function fetchUTC(Request $request)
    {
        $limit = $request->input('limit', 50);
        $beforeId = $request->input('before_id'); 

        $user = Auth::user();
        $UTC_ID = $user->universidad_id ?? 1;
        $blockedIds = $user ? $user->getBlockedUserIds() : [];

        $query = GlobalMessage::where('universidad_id', $UTC_ID)->notModerated()
            ->where(fn($q) => $q->whereNotIn('user_id', $blockedIds)->orWhereNull('user_id'));
        if ($beforeId) {
            $query->where('id', '<', $beforeId);
        }

        $messages = $query->with(['user:id,nombre,username,foto,estado,universidad_id', 'replyTo', 'reactions'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        $formatted = $this->formatMessages($messages, Auth::id(), config('app.url'));
        return response()->json(['messages' => $formatted], 200);
    }

    /**
     * RF-153: Chat de otras UTs (Solo 48 hrs)
     */
    public function fetchOther(Request $request, $universidadId)
    {
        $limit = $request->input('limit', 50);
        $beforeId = $request->input('before_id'); 

        if ($universidadId == 1) {
            return response()->json(['error' => 'Endpoint incorrecto para UTC.'], 400);
        }

        $user = Auth::user();
        $blockedIds = $user ? $user->getBlockedUserIds() : [];

        $query = GlobalMessage::where('universidad_id', $universidadId)
                    ->notModerated()
                    ->where('created_at', '>=', now()->subHours(48))
                    ->where(fn($q) => $q->whereNotIn('user_id', $blockedIds)->orWhereNull('user_id'));

        if ($beforeId) {
            $query->where('id', '<', $beforeId);
        }

        $messages = $query->with(['user:id,nombre,username,foto,estado,universidad_id', 'replyTo', 'reactions'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        $formatted = $this->formatMessages($messages, Auth::id(), config('app.url'));
        return response()->json(['messages' => $formatted], 200);
    }

    /**
     * RF-143, RF-154: Enviar mensaje
     */
    public function send(Request $request)
    {
        $request->validate([
            'contenido' => 'required|string|max:500',
            'chat_type' => 'required|in:universidad,global',
            'universidad_id' => 'nullable|exists:universidades,id',
            'reply_to_message_id' => 'nullable|exists:global_messages,id',
        ]);

        $user = Auth::user();

        // C1 RF-150: Moderación de contenido inapropiado
        $contenido = $request->contenido;
        if (ContentFilterService::containsInappropriateContent($contenido)) {
            return response()->json(['error' => 'Contenido inapropiado detectado. Por favor, cuida el lenguaje en el chat.'], 422);
        }

        // El chat universitario siempre es el de la universidad del estudiante
        $universidadId = $request->chat_type === 'universidad' ? ($user->universidad_id ?? 1) : null;

        $message = GlobalMessage::create([
            'user_id' => $user->id,
            'user_nombre' => $user->nombre, // RF-154 fallback guardado
            'user_username' => $user->username, // RF-154 fallback guardado
            'chat_type' => $request->chat_type,
            'universidad_id' => $universidadId,
            'contenido' => $contenido,
            'is_anonymous' => false,
            'reply_to_message_id' => $request->reply_to_message_id,
        ]);

        $message->load(['user:id,nombre,username,foto,estado,universidad_id', 'replyTo']);
        
        $col = collect([$message]);
        $formattedM = $this->formatMessages($col, $user->id, config('app.url'))->first();

        // RF-142: Broadcasting a Laravel Reverb WebSockets
        $channel = $request->chat_type === 'global' ? 'chat.global' : 'chat.universidad.' . $universidadId;
        broadcast(new GlobalMessageSent($formattedM, $channel))->toOthers();

        return response()->json(['message' => $formattedM], 201);
    }

    /**
     * RF-144: Enviar anónimo (Límite 1 por sala/día)
     */
    public function sendAnonymous(Request $request)
    {
        $request->validate([
            'contenido' => 'required|string|max:500',
            'chat_type' => 'required|in:universidad,global',
            'universidad_id' => 'nullable|exists:universidades,id',
            'reply_to_message_id' => 'nullable|exists:global_messages,id',
        ]);

        $userId = Auth::id();
        $universidadId = $request->chat_type === 'universidad' ? (Auth::user()->universidad_id ?? 1) : null;

        if (!GlobalMessageQuota::canSendAnonymousToday($userId, $request->chat_type)) {
            return response()->json(['error' => 'Ya enviaste tu mensaje anónimo de hoy en este canal.'], 429);
        }

        $contenido = $request->contenido;
        // C1: Filtro de contenido inapropiado
        if (ContentFilterService::containsInappropriateContent($contenido)) {
            return response()->json(['error' => 'Contenido inapropiado detectado. Por favor, cuida el lenguaje en el chat.'], 422);
        }

        $message = GlobalMessage::create([
            'user_id' => $userId, 
            'chat_type' => $request->chat_type,
            'universidad_id' => $universidadId,
            'contenido' => $contenido,
            'is_anonymous' => true,
            'reply_to_message_id' => $request->reply_to_message_id,
        ]);
        
        GlobalMessageQuota::incrementToday($userId, $request->chat_type);

        $message->load('replyTo');

        $col = collect([$message]);
        $formattedM = $this->formatMessages($col, $userId, config('app.url'))->first();

        // RF-142: Broadcasting
        $channel = $request->chat_type === 'global' ? 'chat.global' : 'chat.universidad.' . $universidadId;
        broadcast(new GlobalMessageSent($formattedM, $channel))->toOthers();

        return response()->json([
            'message' => $formattedM,
            'remaining_today' => 0,
        ], 201);
    }

    /**
     * RF-145: Reaccionar
     */
    public function react(Request $request, $messageId)
    {
        $request->validate(['emoji' => 'required|string|max:10']);

        $message = GlobalMessage::findOrFail($messageId);
        $userId = Auth::id();

        GlobalMessageReaction::where('global_message_id', $messageId)
            ->where('user_id', $userId)
            ->delete();

        $reaction = GlobalMessageReaction::create([
            'global_message_id' => $messageId,
            'user_id' => $userId,
            'emoji' => $request->emoji,
        ]);

        return response()->json(['message' => 'Reacción guardada', 'reaction' => $reaction], 201);
    }

    /**
     * Des-reaccionar
     */
    public function unreact($messageId)
    {
        GlobalMessageReaction::where('global_message_id', $messageId)
            ->where('user_id', Auth::id())
            ->delete();

        return response()->json(['message' => 'Reacción eliminada'], 200);
    }

    /**
     * RF-149: Usuarios conectados (Actividad reciente)
     */
    public function onlineUsers()
    {
        $count = User::where('rol_id', 4)
            ->where('is_online', true)
            ->where('last_seen_at', '>=', now()->subMinutes(5))
            ->count();

        return response()->json(['online_users' => $count], 200);
    }

    public function checkAnonymousQuota()
    {
        $canSendUtc = GlobalMessageQuota::canSendAnonymousToday(Auth::id(), 'universidad');
        $canSendGlobal = GlobalMessageQuota::canSendAnonymousToday(Auth::id(), 'global');

        return response()->json([
            'limits' => [
                'utc' => $canSendUtc ? 1 : 0,
                'global' => $canSendGlobal ? 1 : 0
            ]
        ], 200);
    }
}




