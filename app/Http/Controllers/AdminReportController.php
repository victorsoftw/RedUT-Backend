<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    /**
     * RF-256 a RF-261 y RF-270: Ver lista de reportes con filtros
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 20);
        $estado = $request->get('estado'); // pendiente, en_revision, resuelto, rechazado
        $tipo = $request->get('tipo_reporte'); // publicacion, comentario, usuario, etc.
        $razon = $request->get('razon'); // acoso, spam, etc.
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $query = Report::with([
            'reporter:id,nombre,apellidos,username,email,foto',
            'reportedUser:id,nombre,apellidos,username,email,matricula,foto'
        ]);

        if ($estado) {
            $query->where('estado', $estado);
        }

        if ($tipo) {
            $query->where('tipo_reporte', $tipo);
        }

        if ($razon) {
            $query->where('razon', $razon);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $reports = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $reports
        ]);
    }

    /**
     * RF-262 a RF-265: Ver detalle completo del reporte, con perfiles y contenido
     */
    public function show($id)
    {
        $report = Report::with([
            'reporter.profile',
            'reportedUser.profile',
            'post', // Post no usa SoftDeletes (se borra de verdad); withTrashed() aquí causaba error 500
            'comment' => function ($q) {
                $q->withTrashed();
            },
            'product' => function ($q) {
                $q->withTrashed();
            },
            'globalMessage' => function ($q) {
                $q->withTrashed();
            }
        ])->find($id);

        if (!$report) {
            return response()->json(['success' => false, 'message' => 'Reporte no encontrado'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $report
        ]);
    }

    /**
     * RF-266, RF-267, RF-268: Cambiar estado del reporte
     */
    public function updateStatus(Request $request, $id)
    {
        $report = Report::find($id);

        if (!$report) {
            return response()->json(['success' => false, 'message' => 'Reporte no encontrado'], 404);
        }

        $request->validate([
            'estado' => 'required|in:pendiente,en_revision,resuelto,rechazado'
        ]);

        $report->estado = $request->estado;
        $report->reviewed_by = $request->user()->id;
        $report->reviewed_at = now();
        $report->save();

        return response()->json([
            'success' => true,
            'message' => 'Estado del reporte actualizado',
            'data' => $report
        ]);
    }

    /**
     * RF-269: Agregar notas internas al reporte
     */
    public function addNote(Request $request, $id)
    {
        $report = Report::find($id);

        if (!$report) {
            return response()->json(['success' => false, 'message' => 'Reporte no encontrado'], 404);
        }

        $request->validate([
            'notas_admin' => 'required|string'
        ]);

        $report->notas_admin = $request->notas_admin;
        $report->save();

        return response()->json([
            'success' => true,
            'message' => 'Notas internas guardadas correctamente'
        ]);
    }
}




