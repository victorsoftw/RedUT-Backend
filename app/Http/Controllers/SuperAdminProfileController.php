<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use App\Models\UserSanction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Módulo 7 Superadmin: Perfil y Seguridad
 * RF-362 a RF-367
 */
class SuperAdminProfileController extends Controller
{
    /**
     * RF-362: Ver mi perfil de superadministrador
     */
    public function show(Request $request)
    {
        $user = $request->user()->load(['carrera', 'twoFactor', 'tokens']);

        $totalActions = ActivityLog::where('user_id', $user->id)->count();
        $actionsToday = ActivityLog::where('user_id', $user->id)->whereDate('created_at', today())->count();

        return response()->json([
            'success' => true,
            'data'    => [
                'user'          => $user,
                'total_actions' => $totalActions,
                'actions_today' => $actionsToday,
                'active_sessions' => $user->tokens()->count(),
            ],
        ]);
    }

    /**
     * RF-363: Editar mi información personal (contraseña y correo)
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nombre'    => 'sometimes|string|max:255',
            'apellidos' => 'sometimes|string|max:255',
            'email'     => 'sometimes|email|unique:users,email,' . $user->id,
            'foto'      => 'sometimes|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $path             = $request->file('foto')->store('profiles', config('filesystems.media_disk', 'public'));
            $validated['foto'] = $path;
        }

        $user->update($validated);

        ActivityLog::log(
            'superadmin_perfil_actualizado',
            'Superadmin actualizó su perfil',
            $user->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Perfil actualizado correctamente.',
            'data'    => $user->fresh(),
        ]);
    }

    /**
     * RF-363: Cambiar contraseña del superadmin
     */
    public function changePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:12|confirmed', // Regla más estricta para superadmin
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña actual es incorrecta.',
            ], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);

        // Revocar todos los tokens excepto el actual
        $currentToken = $request->bearerToken();
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        ActivityLog::log(
            'superadmin_password_cambiado',
            'Superadmin cambió su contraseña',
            $user->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Contraseña actualizada. Otras sesiones han sido cerradas por seguridad.',
        ]);
    }

    /**
     * RF-365: Cerrar sesiones remotas de mi cuenta
     */
    public function revokeMyOtherSessions(Request $request)
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()->id;

        $revoked = $user->tokens()->where('id', '!=', $currentTokenId)->delete();

        ActivityLog::log(
            'sesiones_propias_cerradas',
            "Superadmin cerró {$revoked} sesiones remotas propias",
            $user->id
        );

        return response()->json([
            'success'         => true,
            'message'         => "{$revoked} sesiones remotas cerradas.",
            'sessions_closed' => $revoked,
        ]);
    }

    /**
     * RF-366: Cerrar sesión remota de cualquier usuario (estudiante, admin, coordinador)
     */
    public function revokeUserSession(Request $request, $userId)
    {
        $user = User::findOrFail($userId);

        // El superadmin no puede cerrar su propia sesión desde aquí
        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Usa la opción de "Cerrar mis otras sesiones" para tu propia cuenta.',
            ], 422);
        }

        $revoked = $user->tokens()->delete();

        ActivityLog::log(
            'sesion_usuario_cerrada_remotamente',
            "Superadmin cerró todas las sesiones del usuario #{$userId} ({$user->email})",
            auth()->id(),
            'User',
            $userId
        );

        return response()->json([
            'success' => true,
            'message' => "Todas las sesiones del usuario {$user->email} han sido cerradas.",
        ]);
    }

    /**
     * Ver mis sesiones activas
     */
    public function mySessions(Request $request)
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()->id;

        $sessions = $user->tokens()
            ->select('id', 'name', 'last_used_at', 'created_at', 'expires_at')
            ->orderBy('last_used_at', 'desc')
            ->get()
            ->map(function ($token) use ($currentTokenId) {
                $token->is_current = $token->id === $currentTokenId;
                return $token;
            });

        return response()->json([
            'success' => true,
            'data'    => $sessions,
        ]);
    }
}




