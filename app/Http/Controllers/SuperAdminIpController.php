<?php

namespace App\Http\Controllers;

use App\Models\BlockedIp;
use App\Models\FailedLoginAttempt;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

/**
 * Gestión de IPs bloqueadas (parte del Módulo 4 y RF-367)
 * RF-351: Recibir notificación cuando se bloquea IP automáticamente
 * RF-367: Bloqueo automático de IP tras 5 intentos fallidos (superadmin puede desbloquear manualmente)
 */
class SuperAdminIpController extends Controller
{
    /**
     * Listar IPs bloqueadas (con filtros)
     */
    public function index(Request $request)
    {
        $query = BlockedIp::with([
            'blockedBy:id,nombre,email',
            'unblockedBy:id,nombre,email',
        ]);

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }
        if ($request->has('tipo')) {
            $query->where('tipo', $request->tipo);
        }
        if ($request->has('ip')) {
            $query->where('ip_address', 'like', '%' . $request->ip . '%');
        }
        if ($request->has('date_from')) {
            $query->whereDate('blocked_at', '>=', $request->date_from);
        }

        $ips = $query->orderBy('blocked_at', 'desc')->paginate(20);

        return response()->json(['success' => true, 'data' => $ips]);
    }

    /**
     * Bloquear una IP manualmente
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'ip_address' => 'required|ip',
            'razon'      => 'required|string|max:500',
            'tipo'       => 'required|in:temporal,permanente',
            'horas'      => 'nullable|integer|min:1|required_if:tipo,temporal',
        ]);

        // Si ya existe un bloqueo activo para esta IP, actualizar
        $existing = BlockedIp::where('ip_address', $validated['ip_address'])->first();
        if ($existing && $existing->activo) {
            return response()->json([
                'success' => false,
                'message' => 'Esta IP ya está bloqueada actualmente.',
                'data'    => $existing,
            ], 422);
        }

        $blocked = BlockedIp::create([
            'ip_address' => $validated['ip_address'],
            'blocked_by' => auth()->id(),
            'razon'      => $validated['razon'],
            'tipo'       => $validated['tipo'],
            'origen'     => 'manual',
            'blocked_at' => now(),
            'expires_at' => $validated['tipo'] === 'temporal'
                ? now()->addHours($validated['horas'])
                : null,
            'activo'     => true,
        ]);

        ActivityLog::log(
            'ip_bloqueada',
            "IP {$validated['ip_address']} bloqueada manualmente ({$validated['tipo']}). Razón: {$validated['razon']}",
            auth()->id(),
            'BlockedIp',
            $blocked->id
        );

        return response()->json([
            'success' => true,
            'message' => "IP {$validated['ip_address']} bloqueada exitosamente.",
            'data'    => $blocked,
        ], 201);
    }

    /**
     * RF-367: Desbloquear una IP manualmente
     */
    public function unblock($id)
    {
        $blocked = BlockedIp::findOrFail($id);

        if (!$blocked->activo) {
            return response()->json([
                'success' => false,
                'message' => 'Esta IP ya no está bloqueada.',
            ], 422);
        }

        $blocked->update([
            'activo'       => false,
            'unblocked_by' => auth()->id(),
            'unblocked_at' => now(),
        ]);

        ActivityLog::log(
            'ip_desbloqueada',
            "IP {$blocked->ip_address} desbloqueada manualmente",
            auth()->id(),
            'BlockedIp',
            $blocked->id
        );

        return response()->json([
            'success' => true,
            'message' => "IP {$blocked->ip_address} desbloqueada exitosamente.",
        ]);
    }

    /**
     * Ver intentos fallidos desde una IP específica
     */
    public function ipFailedAttempts($ip)
    {
        $attempts = FailedLoginAttempt::where('ip_address', $ip)
            ->with(['user:id,nombre,email'])
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        $totalAttempts = FailedLoginAttempt::where('ip_address', $ip)->count();
        $last24h       = FailedLoginAttempt::where('ip_address', $ip)
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return response()->json([
            'success' => true,
            'data'    => [
                'ip'             => $ip,
                'total_attempts' => $totalAttempts,
                'last_24h'       => $last24h,
                'is_blocked'     => BlockedIp::isBlocked($ip),
                'attempts'       => $attempts,
            ],
        ]);
    }

    /**
     * Limpiar bloqueos temporales expirados
     */
    public function cleanupExpired()
    {
        $cleaned = BlockedIp::cleanupExpired();

        return response()->json([
            'success' => true,
            'message' => "{$cleaned} bloqueos temporales expirados limpiados.",
        ]);
    }
}




