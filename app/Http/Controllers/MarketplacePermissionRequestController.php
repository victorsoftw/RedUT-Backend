<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceCategory;
use App\Models\MarketplacePermissionRequest;
use App\Services\ContentFilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MarketplacePermissionRequestController extends Controller
{
    /**
     * Listar categorías con su estado de restricción y la solicitud del usuario actual.
     * GET /marketplace/categories
     */
    public function categories()
    {
        $userId     = Auth::id();
        $categories = MarketplaceCategory::all();

        return response()->json($categories->map(function ($cat) use ($userId) {
            $miSolicitud = null;

            if ($cat->restringida) {
                $req = MarketplacePermissionRequest::where('user_id', $userId)
                    ->where('category_id', $cat->id)
                    ->latest()
                    ->first();

                $miSolicitud = $req ? [
                    'status'        => $req->status,
                    'admin_comment' => $req->admin_comment ?? null,
                ] : null;
            }

            return [
                'id'            => $cat->id,
                'nombre'        => $cat->nombre,
                'restringida'   => (bool) $cat->restringida,
                'evento_activo' => (bool) ($cat->evento_activo ?? false),
                'mi_solicitud'  => $miSolicitud, // null|'pendiente'|'aprobada'|'rechazada'
            ];
        }));
    }

    /**
     * Estado de la solicitud del usuario para una categoría específica.
     * GET /marketplace/permission-requests/my-status?category_id=1
     */
    public function myStatus(Request $request)
    {
        $request->validate([
            'category_id' => 'required|integer|exists:marketplace_categories,id',
        ]);

        $solicitud = MarketplacePermissionRequest::where('user_id', Auth::id())
            ->where('category_id', $request->category_id)
            ->first();

        if (!$solicitud) {
            return response()->json(['status' => null]);
        }

        return response()->json([
            'status'        => $solicitud->status,
            'razon'         => $solicitud->razon,
            'admin_comment' => $solicitud->admin_comment,
            'created_at'    => $solicitud->created_at->diffForHumans(),
            'reviewed_at'   => $solicitud->reviewed_at?->diffForHumans(),
        ]);
    }

    /**
     * Crear (o reenviar si fue rechazada) una solicitud de permiso.
     * POST /marketplace/permission-requests
     *
     * Body: { category_id: int, razon: string (min:20, max:500) }
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4) {
            return response()->json(['message' => 'Solo los estudiantes pueden enviar solicitudes de permiso.'], 403);
        }

        $request->validate([
            'category_id' => 'required|integer|exists:marketplace_categories,id',
            'razon'       => 'required|string|min:20|max:500',
        ]);

        if (ContentFilterService::containsInappropriateContent($request->razon)) {
            return response()->json([
                'message' => 'Tu solicitud contiene lenguaje inapropiado. Por favor, revísala e inténtalo de nuevo.',
                'errors'  => ['razon' => ['El contenido contiene lenguaje inapropiado.']],
            ], 422);
        }

        $category = MarketplaceCategory::findOrFail($request->category_id);

        if (!$category->restringida) {
            return response()->json(['message' => 'Esta categoría no requiere permiso especial.'], 422);
        }

        // Si ya está desbloqueada por evento, no necesita solicitud
        if ($category->evento_activo) {
            return response()->json([
                'message'        => 'Esta categoría ya está desbloqueada para todos durante el evento actual.',
                'evento_activo'  => true,
            ], 422);
        }

        $existing = MarketplacePermissionRequest::where('user_id', $user->id)
            ->where('category_id', $request->category_id)
            ->first();

        if ($existing) {
            if (in_array($existing->status, ['pendiente', 'aprobada'])) {
                return response()->json([
                    'message' => $existing->status === 'aprobada'
                        ? 'Ya tienes permiso aprobado para esta categoría.'
                        : 'Ya tienes una solicitud pendiente. El administrador la revisará pronto.',
                    'status'  => $existing->status,
                ], 422);
            }

            // Fue rechazada o revocada → permitir nueva solicitud (actualiza el registro existente)
            $wasRevoked = $existing->status === 'revocada';

            $existing->update([
                'razon'         => $request->razon,
                'status'        => 'pendiente',
                'reviewed_by'   => null,
                'reviewed_at'   => null,
                'admin_comment' => null,
            ]);

            return response()->json([
                'message' => $wasRevoked
                    ? 'Solicitud enviada correctamente. Recibirás una notificación cuando el administrador la revise.'
                    : 'Solicitud reenviada correctamente. El administrador la revisará.',
                'status'  => 'pendiente',
            ], 201);
        }

        MarketplacePermissionRequest::create([
            'user_id'     => $user->id,
            'category_id' => $request->category_id,
            'razon'       => $request->razon,
            'status'      => 'pendiente',
        ]);

        return response()->json([
            'message' => 'Solicitud enviada correctamente. Recibirás una notificación cuando el administrador la revise.',
            'status'  => 'pendiente',
        ], 201);
    }
}
