<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class UserGeneratedNotification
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
}
