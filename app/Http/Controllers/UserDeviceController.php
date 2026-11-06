<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserDevice;

class UserDeviceController extends Controller
{
    /** Lista los dispositivos con sesión, marcando cuál es el actual. */
    public function index(Request $request)
    {
        $user           = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        $devices = $user->devices()
            ->orderByDesc('last_used_at')
            ->get()
            ->map(fn (UserDevice $d) => [
                'id'           => $d->id,
                'device_name'  => $d->device_name,
                'device_type'  => $this->deviceType((string) $d->user_agent),
                'ip_address'   => $d->ip_address,
                'last_active'  => $d->last_used_at,
                'last_used_at' => $d->last_used_at,
                'trusted'      => (bool) $d->trusted,
                'is_current'   => $currentTokenId !== null && (int) $d->token_id === (int) $currentTokenId,
                'created_at'   => $d->created_at,
            ])
            ->values();

        return response()->json([
            'count'   => $devices->count(),
            'devices' => $devices,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'device_name' => 'required|string|max:255',
            'user_agent'  => 'nullable|string|max:1000',
        ]);

        $device = $request->user()->devices()->create([
            'device_name' => $request->device_name,
            'user_agent'  => $request->user_agent ?? $request->header('User-Agent'),
            'trusted'     => false,
        ]);

        return response()->json(['message' => 'Dispositivo registrado', 'device' => $device->only(['id', 'device_name'])], 201);
    }

    public function markTrusted(Request $request, $id)
    {
        $device = UserDevice::where('user_id', $request->user()->id)->findOrFail($id);
        $device->update(['trusted' => true]);
        return response()->json(['message' => 'Dispositivo marcado como confiable']);
    }

    /** Cierra la sesión de un dispositivo: revoca su token y lo quita de la lista. */
    public function logoutDevice(Request $request, $id)
    {
        $user   = $request->user();
        $device = UserDevice::where('user_id', $user->id)->findOrFail($id);

        if ($device->token_id) {
            $user->tokens()->whereKey($device->token_id)->delete();
        }

        $device->delete();

        return response()->json(['message' => 'Sesión cerrada en ese dispositivo.']);
    }

    /** Cierra todas las sesiones excepto la actual. */
    public function logoutAllDevices(Request $request)
    {
        $user           = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        $user->tokens()->where('id', '!=', $currentTokenId)->delete();

        UserDevice::where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('token_id')->orWhere('token_id', '!=', $currentTokenId))
            ->delete();

        return response()->json(['message' => 'Todas las demás sesiones han sido cerradas.']);
    }

    private function deviceType(string $userAgent): string
    {
        if (str_contains($userAgent, 'iPad') || str_contains($userAgent, 'Tablet')) return 'tablet';
        if (str_contains($userAgent, 'Mobile') || str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'Android')) return 'mobile';
        return 'desktop';
    }
}
