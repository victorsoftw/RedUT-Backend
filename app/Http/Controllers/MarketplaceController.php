<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceProduct;
use App\Models\MarketplaceCategory;
use App\Models\MarketplacePermissionRequest;
use App\Services\ContentFilterService;
use App\Models\MarketplaceProductImage;
use App\Models\MarketplaceProductView;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MarketplaceController extends Controller
{
    /**
     * Obtener todos los productos (RF-127, RF-129, RF-140)
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        $blockedIds = auth()->user()->getBlockedUserIds();

        $miUni = auth()->user()->universidadActualId();

        // Marketplace solo de la universidad del estudiante
        $query = MarketplaceProduct::available()->with(['user:id,nombre,apellidos,username,foto,carrera_id', 'user.carrera', 'images', 'category'])
            ->whereNotIn('user_id', $blockedIds)
            ->whereHas('user', fn($q) => $q->deUniversidad($miUni));

        // Filtrar por categoría
        if ($request->has('category_id') && $request->category_id != '') {
            $query->byCategory($request->category_id);
        }

        // Búsqueda simple adicional en listado
        if ($request->has('search') && $request->search != '') {
            $searchTerm = $request->search;
            $words = explode(' ', $searchTerm);

            $query->where(function($q) use ($words) {
                foreach ($words as $word) {
                    $word = trim($word);
                    if ($word != '') {
                        $q->where(function($subq) use ($word) {
                            $subq->where('titulo', 'LIKE', "%{$word}%")
                                 ->orWhere('descripcion', 'LIKE', "%{$word}%");
                        });
                    }
                }
            });
        }

        // Ordenar (RF-140)
        $orderBy = $request->input('order_by', 'recientes');
        switch ($orderBy) {
            case 'populares':
                $query->popular();
                break;
            case 'precio_asc':
                $query->byPrice('asc');
                break;
            case 'precio_desc':
                $query->byPrice('desc');
                break;
            case 'recientes':
            default:
                $query->recent();
                break;
        }

        $products = $query->paginate(20);
        $baseUrl = config('app.url');

        $formatted = $products->through(function($p) use ($userId, $baseUrl) {
            return $this->formatProductSummary($p, $userId, $baseUrl);
        });

        return response()->json($formatted);
    }

    /**
     * Mis productos (RF-128)
     */
    public function myProducts(Request $request)
    {
        $userId = Auth::id();
        $products = MarketplaceProduct::byUser($userId)
            ->with(['category', 'images'])
            ->recent()
            ->paginate(20);

        $baseUrl = config('app.url');
        $formatted = $products->through(function($p) use ($userId, $baseUrl) {
            return $this->formatProductSummary($p, $userId, $baseUrl);
        });

        return response()->json($formatted);
    }

    /**
     * Ver detalles completos de producto (Suma vista RF-139)
     */
    public function show($id)
    {
        $userId = Auth::id();
        $blockedIds = auth()->user()->getBlockedUserIds();
        $miUni = auth()->user()->universidadActualId();
        $product = MarketplaceProduct::with(['user:id,nombre,apellidos,username,foto,carrera_id', 'user.carrera', 'images', 'category', 'questions.user', 'reviews.user'])
            ->whereNotIn('user_id', $blockedIds)
            ->whereHas('user', fn($q) => $q->deUniversidad($miUni)) // solo de su universidad
            ->findOrFail($id);

        // Si no es el autor registrar vista (prevenir spam básico)
        if ($product->user_id !== $userId) {
            $viewed = MarketplaceProductView::where('product_id', $product->id)
                ->where('user_id', $userId)
                ->where('created_at', '>=', now()->subHours(24))
                ->exists();

            if (!$viewed) {
                MarketplaceProductView::create([
                    'product_id' => $product->id,
                    'user_id' => $userId,
                    'ip_address' => request()->ip()
                ]);
                $product->incrementViews();
            }
        }

        $baseUrl = config('app.url');

        return response()->json([
            'id' => $product->id,
            'titulo' => $product->titulo,
            'descripcion' => $product->descripcion,
            'precio' => $product->precio,
            'moneda' => $product->moneda,
            'tipo' => $product->tipo,
            'estado' => $product->estado,
            'condicion' => $product->condicion,
            'ubicacion' => $product->ubicacion,
            'vistas' => $product->vistas,
            'is_mine' => $product->user_id === $userId,
            'created_at' => $product->created_at->diffForHumans(),
            'category' => $product->category->nombre,
            'is_favorited' => $product->isFavoritedBy($userId),
            'images' => $product->images->sortBy('orden')->map(function($img) use ($baseUrl) {
                return [
                    'id' => $img->id,
                    'url' => $baseUrl . '/media/file?path=' . $img->imagen_url
                ];
            })->values(),
            'seller' => [
                'id' => $product->user->id,
                'nombre' => $product->user->nombre,
                'apellidos' => $product->user->apellidos ?? '',
                'username' => $product->user->username,
                'foto' => $product->user->foto ? $baseUrl . '/media/file?path=' . $product->user->foto : null,
                'carrera' => $product->user->carrera->nombre ?? '',
                'rating' => round($product->getSellerRating(), 1), // RF-134
                'total_reviews' => $product->getSellerReviewsCount(),
                // Insignia confiable: +3 reviews, rating > 4 (RF-141)
                'is_trusted' => $product->getSellerReviewsCount() >= 3 && $product->getSellerRating() >= 4.0
            ],
            // Preguntas incluidas por simplicidad
            'questions' => $product->questions->map(function($q) use ($baseUrl) {
                return [
                    'id' => $q->id,
                    'pregunta' => $q->pregunta,
                    'respuesta' => $q->respuesta,
                    'created_at' => $q->created_at->diffForHumans(),
                    'answered_at' => $q->answered_at ? \Carbon\Carbon::parse($q->answered_at)->diffForHumans() : null,
                    'author' => [
                        'username' => $q->user->username,
                        'nombre' => $q->user->nombre,
                        'foto' => $q->user->foto ? $baseUrl . '/media/file?path=' . $q->user->foto : null,
                    ]
                ];
            })
        ]);
    }

    /**
     * Crear producto (RF-119 a RF-123)
     *
     * Lógica de restricción C2:
     *  1. Si la categoría NO está restringida → publicar libremente.
     *  2. Si está restringida:
     *     a. evento_activo = true  → publicar libremente (evento universitario).
     *     b. Usuario tiene permiso individual aprobado → publicar.
     *     c. Ninguna condición → 403 con categoria_restringida:true.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->rol_id !== 4) {
            return response()->json(['message' => 'Función exclusiva de estudiantes'], 403);
        }

        $request->validate([
            'titulo' => 'required|string|max:150',
            'descripcion' => 'required|string|max:1000',
            'precio' => 'required|numeric|min:0',
            'moneda' => 'nullable|string|size:3',
            'category_id' => 'required',
            'tipo' => 'nullable|in:producto,servicio',
            'condicion' => 'nullable|in:nuevo,usado_como_nuevo,usado_bueno,usado_aceptable',
            'ubicacion' => 'nullable|string|max:100',
            'fotos' => 'required|array|min:1|max:4', // RF-120
            'fotos.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        // C1: Filtro de contenido inapropiado
        if (ContentFilterService::containsInappropriateContent($request->titulo) ||
            ContentFilterService::containsInappropriateContent($request->descripcion)) {
            return response()->json(['message' => 'El título o descripción contienen lenguaje inapropiado.'], 422);
        }

        // C2: Verificar si la categoría está restringida
        $category = MarketplaceCategory::find($request->category_id);
        $approvedPermission = null; // Para auto-revocar al publicar (permiso de uso único)

        if ($category && $category->restringida) {
            // Condición 1: Evento universitario activo → todos pueden publicar
            if (!$category->evento_activo) {
                // Condición 2: Permiso individual aprobado
                $approvedPermission = MarketplacePermissionRequest::where('user_id', $user->id)
                    ->where('category_id', $category->id)
                    ->where('status', 'aprobada')
                    ->first();

                if (!$approvedPermission) {
                    return response()->json([
                        'message'              => 'La categoría "' . $category->nombre . '" está restringida. Puedes solicitar permiso individual o esperar a que se active un evento universitario.',
                        'categoria_restringida' => true,
                    ], 403);
                }
            }
        }

        DB::beginTransaction();

        try {
            $categoryId = $request->category_id ?: 1;

            $product = MarketplaceProduct::create([
                'user_id' => $user->id,
                'titulo' => $request->titulo,
                'descripcion' => $request->descripcion,
                'precio' => $request->precio,
                'moneda' => $request->moneda ?? 'MXN',
                'category_id' => $categoryId,
                'tipo' => $request->tipo ?? 'producto',
                'estado' => 'disponible',
                'condicion' => $request->condicion,
                'ubicacion' => $request->ubicacion,
                'vistas' => 0,
            ]);

            if ($request->hasFile('fotos')) {
                foreach ($request->file('fotos') as $index => $imagen) {
                    $path = $imagen->store('marketplace', config('filesystems.media_disk', 'public'));
                    MarketplaceProductImage::create([
                        'product_id' => $product->id,
                        'imagen_url' => $path,
                        'orden' => $index
                    ]);
                }
            }

            DB::commit();

            // C2-B: Auto-revocar permiso de uso único al publicar en categoría restringida
            if ($approvedPermission) {
                try {
                    $approvedPermission->update([
                        'status'        => 'revocada',
                        'reviewed_by'   => null,
                        'reviewed_at'   => now(),
                        'admin_comment' => 'Permiso utilizado — publicación de uso único completada.',
                    ]);
                    DB::table('notifications')->insert([
                        'user_id'      => $user->id,
                        'tipo'         => 'marketplace_permission',
                        'titulo'       => '📦 Permiso utilizado',
                        'mensaje'      => "Tu permiso para publicar en \"{$category->nombre}\" fue utilizado. Para volver a publicar en esta categoría deberás solicitar un nuevo permiso.",
                        'leida'        => false,
                        'related_type' => 'marketplace_permission_request',
                        'related_id'   => $approvedPermission->id,
                        'data'         => json_encode([
                            'tipo'        => 'marketplace_permission',
                            'status'      => 'revocada',
                            'category'    => $category->nombre,
                            'category_id' => $category->id,
                        ]),
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                } catch (\Exception $eRevoke) {
                    \Illuminate\Support\Facades\Log::warning('Auto-revoke marketplace permission failed: ' . $eRevoke->getMessage());
                }
            }

            return response()->json([
                'message' => 'Publicación creada exitosamente',
                'product_id' => $product->id
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error', 'error' => $this->safeError($e)], 500);
        }
    }

    /**
     * Editar producto (RF-125)
     */
    public function update(Request $request, $id)
    {
        $product = MarketplaceProduct::findOrFail($id);

        if ($product->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $request->validate([
            'titulo' => 'sometimes|string|max:150',
            'descripcion' => 'sometimes|string|max:1000',
            'precio' => 'sometimes|numeric|min:0',
            'moneda' => 'sometimes|string|size:3',
            'category_id' => 'sometimes|exists:marketplace_categories,id',
            'tipo' => 'sometimes|in:producto,servicio',
            'condicion' => 'nullable|in:nuevo,usado_como_nuevo,usado_bueno,usado_aceptable',
            'ubicacion' => 'nullable|string|max:100',
        ]);

        $product->update($request->only([
            'titulo', 'descripcion', 'precio', 'moneda', 'category_id', 'tipo', 'condicion', 'ubicacion'
        ]));

        return response()->json(['message' => 'Publicación actualizada', 'product' => $product]);
    }

    /**
     * Borrar producto (RF-126)
     */
    public function destroy($id)
    {
        $product = MarketplaceProduct::findOrFail($id);

        if ($product->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $product->delete();

        return response()->json(['message' => 'Publicación eliminada correctamente']);
    }

    /**
     * Cambiar estado vendido/disponible (RF-124)
     */
    public function toggleStatus(Request $request, $id)
    {
        $product = MarketplaceProduct::findOrFail($id);

        if ($product->user_id !== Auth::id()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $nuevoEstado = $product->estado === 'disponible' ? 'vendido' : 'disponible';
        $product->update(['estado' => $nuevoEstado]);

        return response()->json(['message' => 'Estado cambiado a ' . $nuevoEstado, 'estado' => $nuevoEstado]);
    }

    /**
     * Productos guardados del usuario autenticado (RF-131)
     */
    public function favorites()
    {
        $user    = Auth::user();
        $userId  = $user->id;
        $baseUrl = config('app.url');

        $products = MarketplaceProduct::whereHas('favorites', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->with(['user:id,nombre,apellidos,username,foto,carrera_id', 'user.carrera', 'images', 'category'])
            ->recent()
            ->paginate(20);

        $formatted = $products->through(function ($p) use ($userId, $baseUrl) {
            $summary = $this->formatProductSummary($p, $userId, $baseUrl);
            $summary['is_favorited'] = true;
            return $summary;
        });

        return response()->json($formatted);
    }

    /**
     * Alternar favorito (RF-131)
     */
    public function toggleFavorite($id)
    {
        $product = MarketplaceProduct::findOrFail($id);
        $userId = Auth::id();

        if ($product->favorites()->where('user_id', $userId)->exists()) {
            $product->favorites()->detach($userId);
            $isFavorited = false;
        } else {
            $product->favorites()->attach($userId);
            $isFavorited = true;
        }

        return response()->json([
            'message' => $isFavorited ? 'Añadido a favoritos' : 'Removido de favoritos',
            'is_favorited' => $isFavorited
        ]);
    }

    /**
     * Helper formatting
     */
    private function formatProductSummary($p, $userId, $baseUrl)
    {
        return [
            'id' => $p->id,
            'titulo' => $p->titulo,
            'descripcion' => \Illuminate\Support\Str::limit($p->descripcion, 80),
            'precio' => $p->precio,
            'moneda' => $p->moneda,
            'tipo' => $p->tipo,
            'estado' => $p->estado,
            'vistas' => $p->vistas,
            'created_at' => $p->created_at->diffForHumans(),
            'category' => $p->category->nombre ?? '',
            'seller' => [
                'id' => $p->user->id,
                'nombre' => $p->user->nombre,
                'username' => $p->user->username,
                'carrera' => $p->user->carrera->nombre ?? '',
            ],
            'images' => $p->images->sortBy('orden')->map(function($img) use ($baseUrl) {
                return $baseUrl . '/media/file?path=' . $img->imagen_url;
            })->values(),
            'is_favorited' => $p->isFavoritedBy($userId),
            'is_mine' => $p->user_id === $userId,
        ];
    }
}
