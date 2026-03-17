<?php

namespace App\Observers;

use App\Models\GlobalMessage;

class GlobalMessageObserver
{
    /**
     * Antes de crear un mensaje, guardar datos del usuario
     */
    public function creating(GlobalMessage $message)
    {
        // Solo si NO es anónimo y tiene usuario
        if (!$message->is_anonymous && $message->user_id) {
            $user = $message->user;
            
            $message->user_nombre = $user->nombre;
            $message->user_username = $user->username;
        }
    }
}