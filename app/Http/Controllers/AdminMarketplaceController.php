<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceCategory;
use App\Models\MarketplacePermissionRequest;
use App\Models\MarketplaceProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdminMarketplaceController extends Controller
{
    // ═══════════════════════════════════════════════════════════════
    // MODERACIÓN DE PRODUCTOS
    // ═══════════════════════════════════════════════════════════════

    /**
     * RF-252: Ver lista de productos o servicios publicados
     * RF-255: Ver historial de productos eliminados
     */
    public function index(Request $request)
    {
        $perPage  = $request->get('per_page', 20);
        $search   = $request->get('search');
        $status   = $request->get('status');
        $category = $request->get('category_id');

        $query = MarketplaceProduct::with([
            'user:id,nombre,apellidos,username,email,foto',
            'category',
            'images'
        ]);

        if ($status === 'eliminados') {
            $query->onlyTrashed();
        } elseif ($status === 'todos') {
            $query->withTrashed();
        }

        if ($category) {
            $query->where('category_id', $category);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('titulo', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%")
                  ->orWhere('id', $search)
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nombre', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%");
                  });
            });
        }

        $products = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json(['success' => true, 'data' => $products]);
    }

    /**
     * RF-253: Ver detalle de un producto o servicio
     */
    public function show($id)
    {
        $product = MarketplaceProduct::withTrashed()->with([
            'user',
            'user.profile',
            'category',
            'images',
            'questions'
        ])->find($id);

        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Producto no encontrado'], 404);
        }

        return response()->json(['success' => true, 'data' => $product]);
    }

    /**
     * RF-254: Eliminar producto inapropiado
     */
    public function destroy($id, Request $request)
    {
        $product = MarketplaceProduct::withTrashed()->find($id);

        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Producto no encontrado'], 404);
        }

        $force = $request->get('force', false);

        if ($force) {
            foreach ($product->images as $img) {
                if ($img->imagen_url) {
                    Storage::disk(config('filesystems.media_disk', 'public'))->delete($img->imagen_url);
                }
            }
            $product->forceDelete();
            $msg = 'Producto eliminado permanentemente';
        } else {
            $product->delete();
            $msg = 'Producto marcado como eliminado';
        }

        return response()->json(['success' => true, 'message' => $msg]);
    }

    /**
     * Restaurar producto eliminado del marketplace
     */
    public function restore($id)
    {
        $product = MarketplaceProduct::withTrashed()->find($id);

        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Producto no encontrado'], 404);
        }

        $product->restore();

        return response()->json(['success' => true, 'message' => 'Producto restaurado exitosamente']);
    }

    // ═══════════════════════════════════════════════════════════════
    // GESTIÓN DE CATEGORÍAS (Restricciones + Evento)
    // ═══════════════════════════════════════════════════════════════

    /**
     * Listar categorías con estado de restricción y evento.
     * GET /admin/marketplace/categorias
     */
    public function categorias()
    {
        $categories = MarketplaceCategory::withCount([
            'products',
        ])->get()->map(function ($cat) {
            $pendientes = MarketplacePermissionRequest::where('category_id', $cat->id)
                ->where('status', 'pendiente')
                ->count();

            return [
                'id'               => $cat->id,
                'nombre'           => $cat->nombre,
                'restringida'      => (bool) $cat->restringida,
                'evento_activo'    => (bool) ($cat->evento_activo ?? false),
                'total_productos'  => $cat->products_count,
                'solicitudes_pendientes' => $pendientes,
            ];
        });

        return response()->json(['success' => true, 'data' => $categories]);
    }

    /**
     * Activar/desactivar el modo evento en una categoría restringida.
     * Cuando evento_activo = true, TODOS los estudiantes pueden publicar libremente.
     * POST /admin/marketplace/categorias/{id}/toggle-evento
     */
    public function toggleEvento($id)
    {
        $category = MarketplaceCategory::find($id);

        if (!$category) {
            return response()->json(['success' => false, 'message' => 'Categoría no encontrada'], 404);
        }

        if (!$category->restringida) {
            return response()->json([
                'success' => false,
                'message' => 'Esta categoría no está restringida y no requiere activación de evento.',
            ], 422);
        }

        $category->update(['evento_activo' => !$category->evento_activo]);

        $estado = $category->evento_activo ? 'activado' : 'desactivado';

        return response()->json([
            'success'       => true,
            'message'       => "Modo evento {$estado} para \"{$category->nombre}\".",
            'evento_activo' => $category->evento_activo,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // SOLICITUDES DE PERMISO INDIVIDUAL
    // ═══════════════════════════════════════════════════════════════

    /**
     * Listar solicitudes de permiso (por defecto: pendientes).
     * GET /admin/marketplace/solicitudes?status=pendiente&category_id=1
     */
    public function solicitudes(Request $request)
    {
        $status     = $request->get('status', 'pendiente'); // pendiente|aprobada|rechazada|todas
        $categoryId = $request->get('category_id');
        $perPage    = $request->get('per_page', 25);

        $query = MarketplacePermissionRequest::with([
            'user:id,nombre,apellidos,username,foto,carrera_id',
            'user.carrera',
            'category:id,nombre',
            'reviewer:id,nombre,username',
        ]);

        if ($status !== 'todas') {
            $query->where('status', $status);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $solicitudes = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json(['success' => true, 'data' => $solicitudes]);
    }

    /**
     * Aprobar o rechazar una solicitud individual.
     * PUT /admin/marketplace/solicitudes/{id}/resolver
     *
     * Body: { decision: 'aprobada'|'rechazada', admin_comment?: string }
     */
    public function resolverSolicitud(Request $request, $id)
    {
        $request->validate([
            'decision'      => 'required|in:aprobada,rechazada',
            'admin_comment' => 'nullable|string|max:500',
        ]);

        $solicitud = MarketplacePermissionRequest::with('user', 'category')->find($id);

        if (!$solicitud) {
            return response()->json(['success' => false, 'message' => 'Solicitud no encontrada'], 404);
        }

        if ($solicitud->status !== 'pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Esta solicitud ya fue procesada.',
            ], 422);
        }

        $solicitud->update([
            'status'        => $request->decision,
            'reviewed_by'   => Auth::id(),
            'reviewed_at'   => now(),
            'admin_comment' => $request->admin_comment,
        ]);

        // Notificar al estudiante (tabla custom del proyecto)
        $aprobada  = $solicitud->status === 'aprobada';
        $categoria = $solicitud->category->nombre ?? 'Alimentos y Bebidas';
        \Illuminate\Support\Facades\DB::table('notifications')->insert([
            'user_id'    => $solicitud->user_id,
            'tipo'       => 'marketplace_permission',
            'titulo'     => $aprobada ? '✅ Permiso aprobado' : '❌ Solicitud rechazada',
            'mensaje'    => $aprobada
                ? "Tu solicitud para publicar en \"$categoria\" fue aprobada. ¡Ya puedes publicar en esa categoría!"
                : "Tu solicitud para publicar en \"$categoria\" fue rechazada." . ($solicitud->admin_comment ? " Motivo: {$solicitud->admin_comment}" : ''),
            'leida'      => false,
            'related_type' => 'marketplace_permission_request',
            'related_id'   => $solicitud->id,
            'data'       => json_encode([
                'tipo'         => 'marketplace_permission',
                'status'       => $solicitud->status,
                'category'     => $categoria,
                'category_id'  => $solicitud->category_id,
                'admin_comment'=> $solicitud->admin_comment,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $accion = $request->decision === 'aprobada' ? 'aprobada' : 'rechazada';

        return response()->json([
            'success' => true,
            'message' => "Solicitud {$accion} correctamente. El estudiante fue notificado.",
            'status'  => $solicitud->status,
        ]);
    }

    /**
     * Revocar un permiso individual previamente aprobado.
     * PUT /admin/marketplace/solicitudes/{id}/revocar
     *
     * Body: { admin_comment?: string }
     */
    public function revocarPermiso(Request $request, $id)
    {
        $request->validate([
            'admin_comment' => 'nullable|string|max:500',
        ]);

        $solicitud = MarketplacePermissionRequest::with('user', 'category')->find($id);

        if (!$solicitud) {
            return response()->json(['success' => false, 'message' => 'Solicitud no encontrada'], 404);
        }

        if ($solicitud->status !== 'aprobada') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden revocar permisos que estén aprobados.',
            ], 422);
        }

        $adminComment = $request->input('admin_comment');

        $solicitud->update([
            'status'        => 'revocada',
            'reviewed_by'   => Auth::id(),
            'reviewed_at'   => now(),
            'admin_comment' => $adminComment,
        ]);

        // Notificar al estudiante (tabla custom del proyecto)
        $categoria = $solicitud->category->nombre ?? 'Alimentos y Bebidas';
        \Illuminate\Support\Facades\DB::table('notifications')->insert([
            'user_id'      => $solicitud->user_id,
            'tipo'         => 'marketplace_permission',
            'titulo'       => '🚫 Permiso revocado',
            'mensaje'      => "Tu permiso para publicar en \"{$categoria}\" fue revocado."
                . ($adminComment ? " Motivo: {$adminComment}" : ' Puedes solicitar un nuevo permiso si lo necesitas.'),
            'leida'        => false,
            'related_type' => 'marketplace_permission_request',
            'related_id'   => $solicitud->id,
            'data'         => json_encode([
                'tipo'          => 'marketplace_permission',
                'status'        => 'revocada',
                'category'      => $categoria,
                'category_id'   => $solicitud->category_id,
                'admin_comment' => $adminComment,
            ]),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permiso revocado correctamente. El estudiante fue notificado.',
            'status'  => 'revocada',
        ]);
    }
}
