<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserDevice;

class UserDeviceController extends Controller
{

    public function index(Request $request)
    {
        $devices = $request->user()->devices()
            ->select('id', 'device_name', 'ip_address', 'last_used_at', 'trusted', 'created_at')
            ->orderByDesc('last_used_at')
            ->get();

        return response()->json([
            'count' => $devices->count(),
            'devices' => $devices
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'device_name' => 'required|string|max:255',
            'user_agent' => 'nullable|string|max:500',
        ]);

        $device = $request->user()->devices()->create([
            'device_name' => $request->device_name,
            'user_agent' => $request->user_agent ?? $request->header('User-Agent'),
            'is_trusted' => false,
        ]);

        return response()->json(['message' => 'Dispositivo registrado', 'device' => $device], 201);
    }

    public function markTrusted(Request $request, $id)
    {
        $device = UserDevice::where('user_id', $request->user()->id)->findOrFail($id);
        $device->update(['is_trusted' => true]);
        return response()->json(['message' => 'Dispositivo marcado como confiable', 'device' => $device]);
    }

    public function logoutDevice(Request $request, $id)
    {
        $device = UserDevice::where('user_id', $request->user()->id)->findOrFail($id);

        // Revocar token exacto (si lo tienes guardado)
        if ($device->token_id) {
            $token = $request->user()->tokens()->find($device->token_id);
            if ($token) {
                $token->delete();
            }
        }

        $device->delete();

        return response()->json(['message' => 'Dispositivo cerrado y eliminado']);
    }
    public function logoutAllDevices(Request $request)
    {
        $user = $request->user();
        
        // Revocar todos los tokens excepto el actual
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();
        
        // Mantener solo el dispositivo actual (si se pudiese identificar)
        // Para simplificar, borramos todos los dispositivos menos los de las vistas actuales
        // Pero lo más limpio es borrarlos todos excepto el token usado.
        UserDevice::where('user_id', $user->id)->delete();

        return response()->json(['message' => 'Todas las demás sesiones han sido cerradas.']);
    }
}




