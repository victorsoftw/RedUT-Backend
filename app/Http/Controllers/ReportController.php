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
            'tipo_reporte' => 'required|in:usuario,post,comentario,mensaje,global_message,marketplace_product',
            'razon' => 'required|in:contenido_sexual,acoso_bullying,lenguaje_ofensivo,spam,desinformacion,suplantacion,otro',
            'descripcion' => 'nullable|string|max:500',
            
            // Según tipo
            'reported_user_id' => 'required_if:tipo_reporte,usuario|exists:users,id',
            'post_id' => 'required_if:tipo_reporte,post|exists:posts,id',
            'comment_id' => 'required_if:tipo_reporte,comentario|exists:comments,id',
            'message_id' => 'required_if:tipo_reporte,mensaje|exists:messages,id',
            'global_message_id' => 'required_if:tipo_reporte,global_message|exists:global_messages,id',
            'marketplace_product_id' => 'required_if:tipo_reporte,marketplace_product|exists:marketplace_products,id',
        ]);

        $report = Report::create([
            'reporter_id' => Auth::id(),
            'tipo_reporte' => $request->tipo_reporte,
            'razon' => $request->razon,
            'descripcion' => $request->descripcion,
            'motivo' => $request->razon, // Guardar razón como motivo también
            'reported_user_id' => $request->reported_user_id,
            'post_id' => $request->post_id,
            'comment_id' => $request->comment_id,
            'message_id' => $request->message_id,
            'global_message_id' => $request->global_message_id,
            'marketplace_product_id' => $request->marketplace_product_id,
            'estado' => 'pendiente',
        ]);

        return response()->json([
            'message' => 'Reporte enviado correctamente',
            'report' => $report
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
}