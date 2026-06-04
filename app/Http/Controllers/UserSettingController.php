<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserSettingController extends Controller
{
    public function show()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Si no existen settings, crearlos por defecto
        if (! $user->settings) {
            $user->settings()->create([]);
            $user->refresh();
        }

        return response()->json($user->settings, 200);
    }

    public function update(Request $request)
    {
        $request->validate([
            'show_online_status' => 'nullable|boolean',
            'private_account' => 'nullable|boolean',
            'allow_message_requests' => 'nullable|boolean',
            'allow_tagging' => 'nullable|string|in:todos,amigos',
            'notification_preferences' => 'nullable|array',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $settings = $user->settings ?? $user->settings()->create([]);

        // Revisar si hubo un cambio en private_account
        $wasPrivate = $settings->private_account;
        $isPrivateNow = $request->input('private_account', $wasPrivate);

        $settings->update($request->only([
            'show_online_status',
            'private_account',
            'allow_message_requests',
            'allow_tagging',
            'notification_preferences',
        ]));

        // Si se cambia de cuenta privada a pública, aceptar todas las solicitudes pendientes
        if ($wasPrivate && !$isPrivateNow) {
            \App\Models\Follower::where('followed_id', $user->id)
                ->where('status', 'pending')
                ->update(['status' => 'accepted']);
        }

        return response()->json([
            'message' => 'Configuraciones actualizadas',
            'settings' => $settings
        ], 200);
    }
}




