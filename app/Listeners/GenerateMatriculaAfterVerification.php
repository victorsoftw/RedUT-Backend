<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Verified;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class GenerateMatriculaAfterVerification
{
    /**
     * Handle the event.
     */
    public function handle(Verified $event): void
    {
        $eventUser = $event->user;

        // Asegurarnos de tener una instancia Eloquent User
        if ($eventUser instanceof User) {
            $user = $eventUser;
        } else {
            // Fallback: buscar por email (si $event->user es otro tipo)
            $email = $eventUser->email ?? null;
            if (! $email) {
                Log::warning('Verified event without valid user/email', ['event_user' => gettype($eventUser)]);
                return;
            }
            $user = User::where('email', $email)->first();
        }

        if (! $user) {
            Log::warning('Verified event: user not found by email', ['email' => $eventUser->email ?? null]);
            return;
        }

        // Si ya tiene matrícula, no hacemos nada
        if ($user->matricula) {
            return;
        }

        // Extraer matrícula del formato de correo: al05-023-0323@utdelacosta.edu.mx
        if (preg_match('/^al(\d{2}-\d{3}-\d{4})@utdelacosta\.edu\.mx$/i', $user->email, $matches)) {
            $user->matricula = $matches[1];
            $user->save();
            Log::info('Matricula generada para usuario', ['user_id' => $user->id, 'matricula' => $user->matricula]);
        } else {
            Log::info('No se pudo extraer matrícula del email', ['email' => $user->email]);
        }
    }
}
