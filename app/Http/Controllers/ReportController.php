<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    /**
     * Crear reporte
     */
    public function store(Request $request)
    {
        $request->validate([
            'tipo_reporte' => 'required|in:usuario,post,comentario,mensaje,producto,chat_global',
            'razon'        => 'required|in:contenido_sexual,acoso_bullying,lenguaje_ofensivo,spam,desinformacion,suplantacion,otro',
            'descripcion'  => 'nullable|string|max:500',

            // Según tipo
            'reported_user_id' => 'required_if:tipo_reporte,usuario|nullable|exists:users,id',
            'post_id'          => 'required_if:tipo_reporte,post|nullable|exists:posts,id',
            'comment_id'       => 'required_if:tipo_reporte,comentario|nullable|exists:comments,id',
            'message_id'       => 'required_if:tipo_reporte,mensaje|nullable|exists:messages,id',
            'product_id'       => 'required_if:tipo_reporte,producto|nullable|exists:marketplace_products,id',
            'global_message_id'=> 'required_if:tipo_reporte,chat_global|nullable|exists:global_messages,id',
        ]);

        $report = Report::create([
            'reporter_id'      => Auth::id(),
            'tipo_reporte'     => $request->tipo_reporte,
            'razon'            => $request->razon,
            'descripcion'      => $request->descripcion,
            'motivo'           => $request->razon,
            'reported_user_id' => $request->reported_user_id,
            'post_id'          => $request->post_id,
            'comment_id'       => $request->comment_id,
            'message_id'       => $request->message_id,
            'product_id'       => $request->product_id,
            'global_message_id'=> $request->global_message_id,
            'estado'           => 'pendiente',
        ]);

        return response()->json([
            'message' => 'Reporte enviado correctamente',
            'report'  => $report
        ], 201);
    }

    /**
     * Ver mis reportes enviados (RF-111)
     */
    public function myReports()
    {
        $reports = Report::where('reporter_id', Auth::id())
            ->with(['reportedUser:id,nombre,username', 'post', 'comment'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['reports' => $reports], 200);
    }

    /**
     * RF-085: Actualizar estado del reporte (Uso principal para Admins)
     * Estructura base para cuando se implemente el panel de moderación.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['estado' => 'required|in:pendiente,revisado,resuelto,desestimado']);

        $report = Report::findOrFail($id);
        $report->estado = $request->estado;
        $report->save();

        // RF-085: Notificación sobre el avance del reporte
        event(new \App\Events\UserGeneratedNotification(
            $report->reporter_id,
            'report_status',
            'El estado de tu reporte ha cambiado a: ' . ucfirst($request->estado),
            'report',
            $report->id,
            ['estado' => $request->estado, 'tipo_reporte' => $report->tipo_reporte]
        ));

        return response()->json(['message' => 'Estado del reporte actualizado', 'report' => $report]);
    }
    /**
     * RF-111 (Sanciones): Ver mis sanciones recibidas
     * Según el plan: el usuario ve advertencias, suspensiones temporales y su motivo.
     */
    public function mySanctions()
    {
        $sanctions = \App\Models\UserSanction::where('user_id', Auth::id())
            ->whereIn('tipo', ['advertencia', 'suspension_temporal'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($s) {
                return [
                    'id'          => $s->id,
                    'tipo'        => $s->tipo,                          // 'advertencia' | 'suspension_temporal'
                    'razon'       => $s->razon,
                    'activa'      => $s->activa,
                    'fecha_inicio' => $s->fecha_inicio?->format('d/m/Y'),
                    'fecha_fin'   => $s->fecha_fin?->format('d/m/Y'),   // null si es advertencia
                    'expirada'    => $s->hasExpired(),
                    'created_at'  => $s->created_at->diffForHumans(),
                ];
            });

        return response()->json(['sanctions' => $sanctions], 200);
    }
}




