<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class UserGeneratedNotification implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $tipo;
    public $mensaje;
    public $relatedType;
    public $relatedId;
    public $data;

    /**
     * Crear nuevo evento
     *
     * @param int $userId ID del usuario que recibe la notificación
     * @param string $tipo Tipo de notificación ('new_follower', 'like_post', etc)
     * @param string $mensaje Descripción de la alerta
     * @param string|null $relatedType  'post', 'user', 'comment', 'message'
     * @param int|null $relatedId ID referenciado
     * @param array|null $data Payload Json para construir UI
     */
    public function __construct($userId, $tipo, $mensaje, $relatedType = null, $relatedId = null, $data = null)
    {
        $this->userId = $userId;
        $this->tipo = $tipo;
        $this->mensaje = $mensaje;
        $this->relatedType = $relatedType;
        $this->relatedId = $relatedId;
        $this->data = $data;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn()
    {
        return new PrivateChannel('App.Models.User.' . $this->userId);
    }

    /**
     * Data to broadcast
     */
    public function broadcastWith()
    {
        return [
            'id' => null, // The DB ID is unknown here, but frontend just needs to know there is a notification
            'tipo' => $this->tipo,
            'mensaje' => $this->mensaje,
            'related_type' => $this->relatedType,
            'related_id' => $this->relatedId,
            'data' => json_encode($this->data),
            'leida' => false,
            'created_at' => now()->toISOString()
        ];
    }
}
