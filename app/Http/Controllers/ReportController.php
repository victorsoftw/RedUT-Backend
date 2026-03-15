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
            'tipo_reporte' => 'required|in:usuario,post,comentario,mensaje',
            'razon' => 'required|in:contenido_sexual,acoso_bullying,lenguaje_ofensivo,spam,desinformacion,suplantacion,otro',
            'descripcion' => 'nullable|string|max:500',
            
            // Según tipo
            'reported_user_id' => 'required_if:tipo_reporte,usuario|exists:users,id',
            'post_id' => 'required_if:tipo_reporte,post|exists:posts,id',
            'comment_id' => 'required_if:tipo_reporte,comentario|exists:comments,id',
            'message_id' => 'required_if:tipo_reporte,mensaje|exists:messages,id',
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
}