<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminMarketplaceController extends Controller
{
    /**
     * RF-252: Ver lista de productos o servicios publicados
     * RF-255: Ver historial de productos eliminados
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 20);
        $search = $request->get('search');
        $status = $request->get('status'); // eliminados, activos, todos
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

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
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

        return response()->json([
            'success' => true,
            'data' => $product
        ]);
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
            // Eliminar imágenes de storage si es eliminación física
            foreach ($product->images as $img) {
                if ($img->imagen_url) {
                    Storage::disk('public')->delete($img->imagen_url);
                }
            }
            $product->forceDelete();
            $msg = 'Producto eliminado permanentemente';
        } else {
            $product->delete(); // Soft delete
            $msg = 'Producto marcado como eliminado';
        }

        return response()->json([
            'success' => true,
            'message' => $msg
        ]);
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

        return response()->json([
            'success' => true,
            'message' => 'Producto restaurado exitosamente'
        ]);
    }
}




