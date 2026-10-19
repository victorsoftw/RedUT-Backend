<?php

namespace App\Http\Controllers;

use App\Models\UserSanction;
use App\Models\SanctionAppeal;
use App\Services\ContentFilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SanctionAppealController extends Controller
{
    /**
     * POST /api/sanctions/{sanctionId}/appeal
     * Estudiante envía apelación para una suspensión temporal activa.
     * Solo se permite una apelación pendiente por sanción a la vez.
     * Si la última fue rechazada, puede enviarse una nueva.
     */
    public function store(Request $request, $sanctionId)
    {
        $user = Auth::user();

        $request->validate([
            'razon'         => 'required|string|min:20|max:1000',
            'evidencia_url' => 'nullable|url|max:2000',
        ]);

        if (ContentFilterService::containsInappropriateContent($request->razon)) {
            return response()->json([
                'message' => 'Tu apelación contiene lenguaje inapropiado. Por favor, revísala e inténtalo de nuevo.',
                'errors'  => ['razon' => ['El contenido contiene lenguaje inapropiado.']],
            ], 422);
        }

        // Verificar que la sanción pertenece al usuario y está activa
        $sanction = UserSanction::where('id', $sanctionId)
            ->where('user_id', $user->id)
            ->where('tipo', 'suspension_temporal')
            ->where('estado', 'activa')
            ->first();

        if (!$sanction) {
            return response()->json([
                'message' => 'No se encontró una suspensión temporal activa para apelar.',
            ], 404);
        }

        // Solo una apelación pendiente por sanción
        $pending = SanctionAppeal::where('sanction_id', $sanctionId)
            ->where('user_id', $user->id)
            ->where('status', 'pendiente')
            ->first();

        if ($pending) {
            return response()->json([
                'message' => 'Ya tienes una apelación pendiente para esta sanción. Por favor espera a que sea revisada.',
                'appeal'  => $pending,
            ], 422);
        }

        $appeal = SanctionAppeal::create([
            'sanction_id'   => $sanction->id,
            'user_id'       => $user->id,
            'razon'         => $request->razon,
            'evidencia_url' => $request->evidencia_url,
            'status'        => 'pendiente',
        ]);

        return response()->json([
            'message' => 'Apelación enviada correctamente. Un administrador la revisará pronto.',
            'appeal'  => $appeal,
        ], 201);
    }

    /**
     * GET /api/sanctions/my-appeals
     * Estudiante obtiene todas sus propias apelaciones (para mostrar estado en la UI).
     */
    public function myAppeals()
    {
        $user = Auth::user();

        $appeals = SanctionAppeal::where('user_id', $user->id)
            ->with(['sanction:id,tipo,razon,fecha_fin,estado'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['appeals' => $appeals]);
    }
}
