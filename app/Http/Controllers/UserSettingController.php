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
            'dark_mode' => 'nullable|boolean',
            'email_notifications' => 'nullable|boolean',
            'push_notifications' => 'nullable|boolean',
            'show_online_status' => 'nullable|boolean',
            'allow_friend_requests' => 'nullable|boolean',
            'allow_tagging' => 'nullable|boolean',
            'private_account' => 'nullable|boolean',
            'language' => 'nullable|string|in:es,en,fr,de', // puedes ampliar idiomas
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $settings = $user->settings ?? $user->settings()->create([]);

        $settings->update($request->only([
            'dark_mode',
            'email_notifications',
            'push_notifications',
            'show_online_status',
            'allow_friend_requests',
            'allow_tagging',
            'private_account',
            'language',
        ]));

        return response()->json([
            'message' => 'Configuraciones actualizadas',
            'settings' => $settings
        ], 200);
    }
}
