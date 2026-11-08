<?php

namespace App\Http\Controllers;

use App\Models\FailedLoginAttempt;
use App\Models\ActivityLog;
use App\Models\BlockedIp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * Módulo 4 Superadmin: Logs y Depuración
 * RF-333 a RF-338
 */
class SuperAdminLogController extends Controller
{
    /**
     * RF-333: Ver log de errores del sistema (laravel.log)
     * RF-336: Filtrar logs por nivel (error, warning, info)
     * RF-337: Filtrar logs por fecha
     */
    public function getErrorLogs(Request $request)
    {
        try {
            $logPath = storage_path('logs/laravel.log');

            if (!File::exists($logPath)) {
                return response()->json([
                    'success' => true,
                    'data'    => [],
                    'message' => 'No hay logs disponibles.',
                ]);
            }

            $lines  = [];
            $handle = fopen($logPath, 'r');
            $buffer = [];
            $entry  = null;

            // Parsear el archivo línea a línea (no cargar todo en memoria)
            while (!feof($handle)) {
                $line = fgets($handle);
                // Nueva entrada comienza con fecha: [YYYY-MM-DD HH:MM:SS]
                if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $matches)) {
                    if ($entry !== null) {
                        $lines[] = $entry;
                    }
                    $entry = [
                        'datetime' => $matches[1],
                        'raw'      => trim($line),
                        'level'    => 'info',
                    ];
                    // Detectar nivel
                    if (preg_match('/\.(ERROR|WARNING|INFO|DEBUG|CRITICAL|ALERT|EMERGENCY|NOTICE):/i', $line, $levelMatch)) {
                        $entry['level'] = strtolower($levelMatch[1]);
                    }
                } elseif ($entry !== null) {
                    $entry['raw'] .= "\n" . trim($line);
                }
            }
            if ($entry !== null) {
                $lines[] = $entry;
            }
            fclose($handle);

            // Filtrar por nivel
            if ($request->has('level') && $request->level !== 'all') {
                $lines = array_filter($lines, fn($l) => $l['level'] === strtolower($request->level));
            }

            // Filtrar por fecha
            if ($request->has('date_from')) {
                $lines = array_filter($lines, fn($l) => substr($l['datetime'], 0, 10) >= $request->date_from);
            }
            if ($request->has('date_to')) {
                $lines = array_filter($lines, fn($l) => substr($l['datetime'], 0, 10) <= $request->date_to);
            }

            // Ordenar más reciente primero y paginar manualmente
            $lines   = array_reverse(array_values($lines));
            $perPage = (int) $request->get('per_page', 50);
            $page    = (int) $request->get('page', 1);
            $total   = count($lines);
            $items   = array_slice($lines, ($page - 1) * $perPage, $perPage);

            return response()->json([
                'success' => true,
                'data'    => [
                    'items'        => $items,
                    'total'        => $total,
                    'per_page'     => $perPage,
                    'current_page' => $page,
                    'last_page'    => (int) ceil($total / $perPage),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al leer el log del sistema.',
                'error'   => $this->safeError($e),
            ], 500);
        }
    }

    /**
     * RF-335: Ver log de intentos de login fallidos
     */
    public function getFailedLogins(Request $request)
    {
        $query = FailedLoginAttempt::with(['user:id,nombre,email']);

        if ($request->has('ip')) {
            $query->where('ip_address', $request->ip);
        }
        if ($request->has('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(30);

        // Agrupar IPs con más intentos
        $topIPs = FailedLoginAttempt::select('ip_address', \Illuminate\Support\Facades\DB::raw('count(*) as intentos'))
            ->groupBy('ip_address')
            ->orderBy('intentos', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'logs'    => $logs,
                'top_ips' => $topIPs,
            ],
        ]);
    }

    /**
     * RF-334: Ver log de actividad crítica (cambios en configuración, acciones de superadmin)
     */
    public function getSecurityLogs(Request $request)
    {
        $query = ActivityLog::with(['user:id,nombre,email,rol_id'])
            ->whereIn('tipo', [
                'coordinador_creado', 'coordinador_actualizado', 'coordinador_desactivado',
                'coordinador_reactivado', 'coordinador_password_cambiado', 'sesion_coordinador_cerrada',
                'admin_creado', 'admin_actualizado', 'admin_desactivado', 'admin_reactivado',
                'admin_password_cambiado', 'sesion_admin_cerrada',
                'ip_bloqueada', 'ip_desbloqueada', 'mantenimiento_activado', 'mantenimiento_desactivado',
                'notificacion_masiva_enviada', 'superadmin_perfil_actualizado', 'superadmin_password_cambiado',
                'logs_limpiados',
            ]);

        if ($request->has('tipo')) {
            $query->where('tipo', $request->tipo);
        }
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(30);

        return response()->json(['success' => true, 'data' => $logs]);
    }

    /**
     * RF-338: Limpiar logs antiguos
     */
    public function cleanOldLogs(Request $request)
    {
        $request->validate([
            'days' => 'required|integer|min:7|max:365',
            'tipo' => 'nullable|in:failed_logins,system,activity',
        ]);

        $days    = $request->days;
        $tipo    = $request->get('tipo', 'all');
        $deleted = 0;

        if (in_array($tipo, ['failed_logins', 'all'])) {
            $deleted += FailedLoginAttempt::where('created_at', '<', now()->subDays($days))->delete();
        }

        if (in_array($tipo, ['activity', 'all'])) {
            $deleted += ActivityLog::where('created_at', '<', now()->subDays($days))->delete();
        }

        if (in_array($tipo, ['system', 'all'])) {
            // Limpiar el archivo de log del sistema dejando solo últimas 1000 líneas
            $logPath = storage_path('logs/laravel.log');
            if (File::exists($logPath)) {
                $lines = file($logPath);
                if (count($lines) > 1000) {
                    $recentLines = array_slice($lines, -1000);
                    file_put_contents($logPath, implode('', $recentLines));
                }
            }
        }

        ActivityLog::log(
            'logs_limpiados',
            "Logs de más de {$days} días eliminados (tipo: {$tipo}). Registros eliminados: {$deleted}",
            auth()->id()
        );

        return response()->json([
            'success' => true,
            'message' => "Limpieza completada. {$deleted} registros de BD eliminados.",
        ]);
    }
}




