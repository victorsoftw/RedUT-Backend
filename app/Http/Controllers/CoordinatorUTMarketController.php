<?php

namespace App\Http\Controllers;

use App\Models\UtMarketCategory;
use App\Models\UtProduct;
use App\Models\UtProductImage;
use App\Models\UtProductQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CoordinatorUTMarketController extends Controller
{
    // ─── CATEGORÍAS ──────────────────────────────────────────────────────────

    /**
     * Listar categorías activas (usado por coordinador y estudiante).
     */
    public function getCategories()
    {
        $categories = UtMarketCategory::where('activo', true)
            ->orderBy('orden')
            ->get(['id', 'nombre', 'slug', 'icono']);

        return response()->json(['data' => $categories]);
    }

    // ─── COORDINADOR ─────────────────────────────────────────────────────────

    /**
     * Listar todos los productos UT (coordinador ve todos los suyos + estado).
     */
    public function index(Request $request)
    {
        $query = UtProduct::with(['images', 'categoria'])
            ->where('created_by', Auth::id());

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('search')) {
            $query->where('titulo', 'like', '%' . $request->search . '%');
        }

        $products = $query->latest()->get()->map(fn($p) => $this->formatProduct($p));

        return response()->json(['data' => $products]);
    }

    /**
     * Crear un producto UT con imágenes.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'titulo'      => 'required|string|max:255',
            'descripcion' => 'required|string',
            'precio'      => 'required|numeric|min:0',
            'categoria_id'=> 'required|integer|exists:ut_market_categories,id',
            'estado'      => ['required', Rule::in(['disponible', 'agotado', 'descontinuado'])],
            'stock'       => 'nullable|integer|min:0',
            'imagenes'    => 'nullable|array|max:6',
            'imagenes.*'  => 'image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        DB::beginTransaction();
        try {
            $product = UtProduct::create([
                'created_by'  => Auth::id(),
                'titulo'      => $validated['titulo'],
                'descripcion' => $validated['descripcion'],
                'precio'      => $validated['precio'],
                'categoria_id'=> $validated['categoria_id'],
                'estado'      => $validated['estado'],
                'stock'       => $validated['stock'] ?? null,
            ]);

            if ($request->hasFile('imagenes')) {
                foreach ($request->file('imagenes') as $index => $file) {
                    $path = $file->store('ut_products', config('filesystems.media_disk', config('filesystems.media_disk', 'public')));
                    UtProductImage::create([
                        'product_id' => $product->id,
                        'imagen_url' => $path,
                        'orden'      => $index,
                    ]);
                }
            }

            DB::commit();
            $product->load(['images', 'categoria']);
            return response()->json(['data' => $this->formatProduct($product)], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error al crear el producto.', 'error' => $this->safeError($e)], 500);
        }
    }

    /**
     * Actualizar un producto UT.
     */
    public function update(Request $request, $id)
    {
        $product = UtProduct::where('created_by', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'titulo'             => 'sometimes|required|string|max:255',
            'descripcion'        => 'sometimes|required|string',
            'precio'             => 'sometimes|required|numeric|min:0',
            'categoria_id'       => 'sometimes|required|integer|exists:ut_market_categories,id',
            'estado'             => ['sometimes', 'required', Rule::in(['disponible', 'agotado', 'descontinuado'])],
            'stock'              => 'nullable|integer|min:0',
            'imagenes'           => 'nullable|array|max:6',
            'imagenes.*'         => 'image|mimes:jpeg,png,jpg,webp|max:4096',
            'eliminar_imagenes'  => 'nullable|array',
            'eliminar_imagenes.*'=> 'integer',
        ]);

        DB::beginTransaction();
        try {
            $product->update([
                'titulo'       => $validated['titulo']       ?? $product->titulo,
                'descripcion'  => $validated['descripcion']  ?? $product->descripcion,
                'precio'       => $validated['precio']       ?? $product->precio,
                'categoria_id' => $validated['categoria_id'] ?? $product->categoria_id,
                'estado'       => $validated['estado']       ?? $product->estado,
                'stock'        => array_key_exists('stock', $validated) ? $validated['stock'] : $product->stock,
            ]);

            // Eliminar imágenes seleccionadas
            if (!empty($validated['eliminar_imagenes'])) {
                $toDelete = UtProductImage::whereIn('id', $validated['eliminar_imagenes'])
                    ->where('product_id', $product->id)
                    ->get();
                foreach ($toDelete as $img) {
                    Storage::disk(config('filesystems.media_disk', 'public'))->delete($img->imagen_url);
                    $img->delete();
                }
            }

            // Agregar nuevas imágenes
            if ($request->hasFile('imagenes')) {
                $maxOrden = UtProductImage::where('product_id', $product->id)->max('orden') ?? -1;
                foreach ($request->file('imagenes') as $file) {
                    $path = $file->store('ut_products', config('filesystems.media_disk', config('filesystems.media_disk', 'public')));
                    UtProductImage::create([
                        'product_id' => $product->id,
                        'imagen_url' => $path,
                        'orden'      => ++$maxOrden,
                    ]);
                }
            }

            DB::commit();
            $product->load(['images', 'categoria']);
            return response()->json(['data' => $this->formatProduct($product)]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error al actualizar el producto.', 'error' => $this->safeError($e)], 500);
        }
    }

    /**
     * Eliminar un producto UT (soft delete).
     */
    public function destroy($id)
    {
        $product = UtProduct::where('created_by', Auth::id())->findOrFail($id);

        foreach ($product->images as $img) {
            Storage::disk(config('filesystems.media_disk', 'public'))->delete($img->imagen_url);
        }

        $product->delete();
        return response()->json(['message' => 'Producto eliminado correctamente.']);
    }

    /**
     * Obtener preguntas de un producto (para el coordinador).
     */
    public function getQuestions($id)
    {
        $product = UtProduct::where('created_by', Auth::id())->findOrFail($id);

        $questions = UtProductQuestion::with('user')
            ->where('product_id', $product->id)
            ->latest()
            ->get()
            ->map(fn($q) => $this->formatQuestion($q));

        return response()->json(['data' => $questions]);
    }

    /**
     * Responder una pregunta.
     */
    public function answerQuestion(Request $request, $id, $qId)
    {
        $product = UtProduct::where('created_by', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'respuesta' => 'required|string|max:1000',
        ]);

        $question = UtProductQuestion::where('product_id', $product->id)->findOrFail($qId);
        $question->update([
            'respuesta'     => $validated['respuesta'],
            'respondido_at' => now(),
        ]);

        return response()->json(['data' => $this->formatQuestion($question->fresh('user'))]);
    }

    // ─── ESTUDIANTES ──────────────────────────────────────────────────────────

    /**
     * Listar productos UT disponibles (vista pública para estudiantes).
     */
    public function publicIndex(Request $request)
    {
        // MercadoUT: solo productos publicados por la universidad del estudiante
        $miUni = Auth::user()->universidadActualId();
        $query = UtProduct::with(['images', 'createdBy', 'categoria'])
            ->where('estado', 'disponible')
            ->whereHas('createdBy', fn($q) => $q->deUniversidad($miUni));

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }
        if ($request->filled('search')) {
            $query->where('titulo', 'like', '%' . $request->search . '%');
        }

        $products = $query->latest()->get()->map(fn($p) => $this->formatProduct($p, true));

        return response()->json(['data' => $products]);
    }

    /**
     * Ver detalle de un producto UT (con preguntas respondidas).
     */
    public function publicShow($id)
    {
        $miUni = Auth::user()->universidadActualId();
        $product = UtProduct::with(['images', 'createdBy', 'categoria'])
            ->whereHas('createdBy', fn($q) => $q->deUniversidad($miUni))
            ->findOrFail($id);
        $product->increment('vistas');

        $questions = UtProductQuestion::with('user')
            ->where('product_id', $id)
            ->whereNotNull('respuesta')
            ->latest()
            ->get()
            ->map(fn($q) => $this->formatQuestion($q));

        $data = $this->formatProduct($product, true);
        $data['preguntas'] = $questions;

        return response()->json(['data' => $data]);
    }

    /**
     * Estudiante hace una pregunta sobre un producto.
     */
    public function askQuestion(Request $request, $id)
    {
        $product = UtProduct::findOrFail($id);

        $validated = $request->validate([
            'pregunta' => 'required|string|max:500',
        ]);

        $question = UtProductQuestion::create([
            'product_id' => $product->id,
            'user_id'    => Auth::id(),
            'pregunta'   => $validated['pregunta'],
        ]);

        return response()->json(['data' => $this->formatQuestion($question->load('user'))], 201);
    }

    // ─── HELPERS ──────────────────────────────────────────────────────────────

    private function formatProduct(UtProduct $product, bool $publicView = false): array
    {
        $data = [
            'id'          => $product->id,
            'titulo'      => $product->titulo,
            'descripcion' => $product->descripcion,
            'precio'      => (float) $product->precio,
            'categoria'   => $product->relationLoaded('categoria') && $product->categoria
                ? ['id' => $product->categoria->id, 'nombre' => $product->categoria->nombre, 'slug' => $product->categoria->slug]
                : null,
            'estado'      => $product->estado,
            'stock'       => $product->stock,
            'vistas'      => $product->vistas,
            'created_at'  => $product->created_at,
            'imagenes'    => $product->images->map(fn($img) => [
                'id'    => $img->id,
                'url'   => config('app.url') . '/media/file?path=' . $img->imagen_url,
                'orden' => $img->orden,
            ])->values(),
        ];

        if ($publicView && $product->relationLoaded('createdBy') && $product->createdBy) {
            $u = $product->createdBy;
            $data['coordinador'] = [
                'id'     => $u->id,
                'nombre' => trim("{$u->nombre} {$u->apellidos}"),
                'foto'   => $u->foto ? config('app.url') . '/media/file?path=' . $u->foto : null,
            ];
        }

        return $data;
    }

    private function formatQuestion(UtProductQuestion $q): array
    {
        $u = $q->user;

        return [
            'id'            => $q->id,
            'pregunta'      => $q->pregunta,
            'respuesta'     => $q->respuesta,
            'respondido_at' => $q->respondido_at,
            'created_at'    => $q->created_at,
            'usuario'       => $u ? [
                'id'     => $u->id,
                'nombre' => trim("{$u->nombre} {$u->apellidos}"),
                'foto'   => $u->foto ? config('app.url') . '/media/file?path=' . $u->foto : null,
            ] : null,
        ];
    }
}
