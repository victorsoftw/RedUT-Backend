<?php

namespace App\Http\Controllers;

use App\Models\MassNotification;
use App\Models\AdminNotificationPreference;
use App\Models\Notification;
use App\Models\User;
use App\Models\Carrera;
use App\Models\DireccionAcademica;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Módulo 6 Superadmin: Notificaciones
 * RF-348 a RF-361
 */
class SuperAdminNotificationController extends Controller
{
    /**
     * RF-357 a RF-360: Enviar notificación masiva
     * - RF-357: a todos los estudiantes
     * - RF-358: a estudiantes de carrera específica
     * - RF-359: a estudiantes de dirección específica
     * - RF-360: a estudiante específico
     */
    public function sendMassive(Request $request)
    {
        $validated = $request->validate([
            'titulo'       => 'required|string|max:255',
            'mensaje'      => 'required|string',
            'tipo'         => 'required|in:general,urgente,mantenimiento,academico',
            'destinatarios' => 'required|in:todos,por_carrera,por_direccion,individual',
            'carrera_id'   => 'nullable|exists:carreras,id|required_if:destinatarios,por_carrera',
            'direccion_id' => 'nullable|exists:direcciones_academicas,id|required_if:destinatarios,por_direccion',
            'user_id'      => 'nullable|exists:users,id|required_if:destinatarios,individual',
        ]);

        // Construir query de destinatarios
        $query = User::where('rol_id', 4)->where('estado', 'activo');

        if ($validated['destinatarios'] === 'por_carrera' && !empty($validated['carrera_id'])) {
            $query->where('carrera_id', $validated['carrera_id']);
        } elseif ($validated['destinatarios'] === 'por_direccion' && !empty($validated['direccion_id'])) {
            $query->where('direccion_academica_id', $validated['direccion_id']);
        } elseif ($validated['destinatarios'] === 'individual' && !empty($validated['user_id'])) {
            $query->where('id', $validated['user_id']);
        }

        $recipients = $query->pluck('id');
        $total      = $recipients->count();

        if ($total === 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontraron destinatarios para los filtros aplicados.',
            ], 422);
        }

        // Registrar la notificación masiva
        $massNotif = MassNotification::create([
            'sent_by'             => auth()->id(),
            'titulo'              => $validated['titulo'],
            'mensaje'             => $validated['mensaje'],
            'tipo'                => $validated['tipo'],
            'destinatarios'       => $validated['destinatarios'],
            'carrera_id'          => $validated['carrera_id'] ?? null,
            'direccion_id'        => $validated['direccion_id'] ?? null,
            'total_destinatarios' => $total,
            'total_enviadas'      => 0,
            'estado'              => 'enviando',
            'enviado_at'          => now(),
        ]);

        // Crear notificaciones individuales en lotes (chunks) para no explotar memoria
        $enviadas = 0;
        $chunks   = $recipients->chunk(200);

        foreach ($chunks as $chunk) {
            $notifications = $chunk->map(fn($uid) => [
                'user_id'    => $uid,
                'tipo'       => 'mass_notification',
                'titulo'     => $validated['titulo'],
                'mensaje'    => $validated['mensaje'],
                'data'       => json_encode(['mass_notification_id' => $massNotif->id, 'tipo_notif' => $validated['tipo']]),
                'leida'      => false,
                'created_at' => now(),
                'updated_at' => now(),
            ])->toArray();

            DB::table('notifications')->insert($notifications);
            $enviadas += count($notifications);
        }

        // Actualizar estado y conteo
        $massNotif->update([
            'total_enviadas' => $enviadas,
            'estado'         => 'completado',
        ]);

        ActivityLog::log(
            'notificacion_masiva_enviada',
            "Notificación masiva '{$validated['titulo']}' enviada a {$enviadas} usuarios (destino: {$validated['destinatarios']})",
            auth()->id(),
            'MassNotification',
            $massNotif->id
        );

        return response()->json([
            'success'  => true,
            'message'  => "Notificación enviada a {$enviadas} usuarios.",
            'data'     => $massNotif->fresh(),
        ], 201);
    }

    /**
     * RF-361: Ver historial de notificaciones masivas enviadas
     */
    public function history(Request $request)
    {
        $query = MassNotification::with([
            'sentBy:id,nombre,email',
            'carrera:id,nombre',
            'direccion:id,nombre',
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

        $history = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json(['success' => true, 'data' => $history]);
    }

    // ===========================================================
    // PREFERENCIAS DE NOTIFICACIONES (RF-356)
    // ===========================================================

    /**
     * RF-356: Ver qué notificaciones está configurado para recibir el superadmin
     */
    public function getPreferences(Request $request)
    {
        $prefs = AdminNotificationPreference::getOrCreate(auth()->id());

        return response()->json(['success' => true, 'data' => $prefs]);
    }

    /**
     * RF-356: Configurar preferencias de notificaciones
     */
    public function updatePreferences(Request $request)
    {
        $validated = $request->validate([
            'nueva_cuenta_admin'     => 'sometimes|boolean',
            'desactivacion_cuenta'   => 'sometimes|boolean',
            'logins_fallidos'        => 'sometimes|boolean',
            'ip_bloqueada'           => 'sometimes|boolean',
            'reporte_urgente'        => 'sometimes|boolean',
            'suspension_permanente'  => 'sometimes|boolean',
            'error_critico'          => 'sometimes|boolean',
            'almacenamiento_critico' => 'sometimes|boolean',
            'notificar_en_app'       => 'sometimes|boolean',
            'notificar_por_email'    => 'sometimes|boolean',
        ]);

        $prefs = AdminNotificationPreference::getOrCreate(auth()->id());
        $prefs->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Preferencias de notificación actualizadas.',
            'data'    => $prefs,
        ]);
    }
}




