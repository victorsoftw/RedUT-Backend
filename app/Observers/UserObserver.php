<?php

namespace App\Observers;

use App\Models\User;
use App\Models\Carrera;

class UserObserver
{
    public function creating(User $user): void
    {
        // ✅ YA NO necesitamos asignar direccion_academica_id ni universidad_id
        // Se obtienen automáticamente vía relaciones Eloquent
        
        // Si necesitas hacer algo al crear usuario, hazlo aquí
        // Por ejemplo, generar username si no existe:
        if (!$user->username && $user->email) {
            $user->username = $this->generateUsername($user->email);
        }
    }

    /**
     * Handle the User "updating" event.
     */
    public function updating(User $user): void
    {
        // ✅ YA NO necesitamos actualizar direccion_academica_id ni universidad_id
        // Se obtienen automáticamente vía relaciones Eloquent
    }
    
    /**
     * Generar username desde email
     */
    private function generateUsername(string $email): string
    {
        $username = explode('@', $email)[0];
        return strtolower($username);
    }
}

