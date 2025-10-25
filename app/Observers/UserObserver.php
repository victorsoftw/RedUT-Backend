<?php

namespace App\Observers;

use App\Models\User;
use App\Models\Carrera;

class UserObserver
{
    public function creating(User $user)
    {
        // Si el usuario seleccionó una carrera válida...
        if ($user->carrera_id) {
            $carrera = Carrera::with('direccionAcademica.universidad')->find($user->carrera_id);

            if ($carrera) {
                // Asegurar coherencia automática:
                $user->direccion_academica_id = $carrera->direccion_academica_id;
                $user->universidad_id = $carrera->direccionAcademica->universidad_id;
            }
        }
    }

    public function updating(User $user)
    {
        // Misma lógica al actualizar carrera
        if ($user->isDirty('carrera_id')) {
            $carrera = Carrera::with('direccionAcademica.universidad')->find($user->carrera_id);

            if ($carrera) {
                $user->direccion_academica_id = $carrera->direccion_academica_id;
                $user->universidad_id = $carrera->direccionAcademica->universidad_id;
            }
        }
    }
}
