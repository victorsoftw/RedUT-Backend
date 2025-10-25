<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UserProfileController extends Controller
{
    public function show()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (! $user->profile) {
            $user->profile()->create([]);
            $user->refresh();
        }

        $user->load('profile.actividadExtracurricular', 'profile.sentimentalStatus', 'settings', 'hobbies');

        return response()->json([
            'user' => $user,
            'profile' => $user->profile,
            'settings' => $user->settings,
            'hobbies' => $user->hobbies,
            'foto_url' => $user->foto ? Storage::url($user->foto) : null,
        ], 200);
    }

    public function update(Request $request)
    {
        $request->validate([
            'birthday' => 'nullable|date',
            'description' => 'nullable|string|max:1000',
            'sentimental_status_id' => 'nullable|exists:sentimental_statuses,id',
            'actividad_extracurricular_id' => 'nullable|exists:actividades_extracurriculares,id',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $profile = $user->profile ?? $user->profile()->create([]);

        $profile->update($request->only([
            'birthday',
            'description',
            'sentimental_status_id',
            'actividad_extracurricular_id',
        ]));

        return response()->json([
            'message' => 'Perfil actualizado',
            'profile' => $profile,
        ], 200);
    }

    public function updateFoto(Request $request)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png|max:4096',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($user->foto) {
            Storage::disk('public')->delete($user->foto);
        }

        $path = $request->file('foto')->store('fotos_perfil', 'public');
        if (! $path) {
            return response()->json(['message' => 'Error al subir la foto.'], 500);
        }

        $user->update(['foto' => $path]);
        $url = Storage::url($path);

        return response()->json([
            'message' => 'Foto actualizada',
            'path' => $path,
            'url' => asset('storage/' . $path),
        ], 200);
    }
}
