<?php

namespace App\Listeners;

use App\Events\UserGeneratedNotification;
use App\Models\Notification;

class SaveNotificationListener
{
    /**
     * Handle the event.
     */
    public function handle(UserGeneratedNotification $event): void
    {
        // Guardamos en la tabla personalizada `notifications`
        Notification::create([
            'user_id' => $event->userId,
            'tipo' => $event->tipo,
            'mensaje' => $event->mensaje,
            'related_type' => $event->relatedType,
            'related_id' => $event->relatedId,
            'data' => $event->data,
            'leida' => false,
        ]);
        
        // (Futuro: Aquí se puede emitir el evento a Laravel Echo/Reverb si es necesario)
    }
}
