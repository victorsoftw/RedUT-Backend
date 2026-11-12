<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Post;
use App\Models\Hashtag;
use App\Models\SearchHistory;
use App\Models\MarketplaceProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchController extends Controller
{
    /**
     * Buscar usuarios (RF-094, RF-095)
     */
    public function users(Request $request)
    {
        $query = $request->input('query', '');
        $searchBy = $request->input('search_by', 'username'); // 'username' o 'matricula'

        if (strlen($query) < 2) {
            return response()->json(['users' => []], 200);
        }

        $blockedIds = Auth::user()->getBlockedUserIds();

        $users = User::where('rol_id', 4)
            ->where('estado', 'activo')
            ->whereNotIn('id', $blockedIds);

        // RF-094: Buscar por username
        if ($searchBy === 'username') {
            $users->where(function($q) use ($query) {
                $q->where('username', 'LIKE', "%{$query}%")
                  ->orWhere('nombre', 'LIKE', "%{$query}%")
                  ->orWhere('apellidos', 'LIKE', "%{$query}%");
            });
        }

        // RF-095: Buscar por matrícula (con privacidad)
        if ($searchBy === 'matricula') {
            $users->where('matricula', 'LIKE', "%{$query}%")
                ->where(function($q) {
                    $q->whereDoesntHave('profile')
                      ->orWhereHas('profile', function($q2) {
                          $q2->where('show_matricula', true);
                      });
                });
        }

        $results = $users->limit(20)
            ->get(['id', 'nombre', 'apellidos', 'username', 'matricula', 'foto']);

        // Guardar en historial (RF-098)
        SearchHistory::create([
            'user_id' => Auth::id(),
            'query' => $query,
            'tipo' => 'usuario',
        ]);

        $baseUrl = config('app.url');
        $formatted = $results->map(function($u) use ($baseUrl) {
            return [
                'id' => $u->id,
                'nombre' => $u->nombre,
                'apellidos' => $u->apellidos ?? '',
                'username' => $u->username,
                'matricula' => $u->matricula,
                'foto' => $u->foto ? $baseUrl . '/media/file?path=' . $u->foto : null,
            ];
        });

        return response()->json(['users' => $formatted], 200);
    }

    /**
     * Buscar publicaciones por texto (RF-096)
     */
    public function posts(Request $request)
    {
        $query = $request->input('query', '');

        if (strlen($query) < 2) {
            return response()->json(['posts' => []], 200);
        }

        $blockedIds = Auth::user()->getBlockedUserIds();

        $posts = Post::where('texto', 'LIKE', "%{$query}%")
            ->where('estado', 'activo')
            ->visiblePara(Auth::user())
            ->whereNotIn('user_id', $blockedIds)
            ->with(['user:id,nombre,username,foto,carrera_id', 'user.carrera', 'images', 'reactions', 'comments'])
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        // Guardar en historial
        SearchHistory::create([
            'user_id' => Auth::id(),
            'query' => $query,
            'tipo' => 'publicacion',
        ]);

        return response()->json(['posts' => $posts], 200);
    }

    /**
     * Buscar publicaciones por hashtag (RF-097)
     */
    public function hashtags(Request $request)
    {
        $hashtag = $request->input('hashtag', '');

        if (strlen($hashtag) < 1) {
            return response()->json(['posts' => []], 200);
        }

        // Buscar hashtag (sin #)
        $hashtagModel = Hashtag::where('nombre', strtolower(str_replace('#', '', $hashtag)))
            ->first();

        if (!$hashtagModel) {
            return response()->json(['posts' => []], 200);
        }

        $blockedIds = Auth::user()->getBlockedUserIds();

        $posts = $hashtagModel->posts()
            ->where('posts.estado', 'activo')
            ->whereNotIn('user_id', $blockedIds)
            ->with(['user:id,nombre,username,foto', 'images', 'reactions', 'comments'])
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        // Guardar en historial
        SearchHistory::create([
            'user_id' => Auth::id(),
            'query' => $hashtag,
            'tipo' => 'hashtag',
        ]);

        return response()->json(['posts' => $posts], 200);
    }

    /**
     * Ver historial de búsquedas (RF-098)
     */
    public function history()
    {
        $history = SearchHistory::getRecent(Auth::id(), 20);

        return response()->json(['history' => $history], 200);
    }

    /**
     * Borrar historial de búsquedas (RF-099)
     */
    public function clearHistory()
    {
        SearchHistory::clearHistory(Auth::id());

        return response()->json(['message' => 'Historial borrado'], 200);
    }

    /**
     * RF-140: Buscar productos/servicios en Marketplace por palabras clave
     */
    public function marketplace(Request $request)
    {
        $query = $request->input('query', '');

        if (strlen($query) < 2) {
            return response()->json(['products' => []], 200);
        }

        $words = explode(' ', $query);

        $products = MarketplaceProduct::where(function($q) use ($words) {
            foreach ($words as $word) {
                $word = trim($word);
                if ($word != '') {
                    $q->where(function($subq) use ($word) {
                        $subq->where('titulo', 'LIKE', "%{$word}%")
                             ->orWhere('descripcion', 'LIKE', "%{$word}%");
                    });
                }
            }
        })
        ->available()
        ->whereHas('user', fn($q) => $q->deUniversidad(Auth::user()->universidadActualId())) // Marketplace de su universidad
        ->with(['user:id,nombre,username,foto,carrera_id', 'user.carrera', 'category', 'images'])
        ->orderBy('created_at', 'desc')
        ->limit(20)
        ->get();

        // Guardar en historial
        SearchHistory::create([
            'user_id' => Auth::id(),
            'query' => $query,
            'tipo' => 'producto',
        ]);

        $baseUrl = config('app.url');
        $userId = Auth::id();

        $formatted = $products->map(function($p) use ($baseUrl, $userId) {
            return [
                'id' => $p->id,
                'titulo' => $p->titulo,
                'descripcion' => substr($p->descripcion, 0, 100) . '...',
                'precio' => $p->precio,
                'moneda' => $p->moneda,
                'tipo' => $p->tipo,
                'seller' => [
                    'nombre' => $p->user->nombre,
                    'username' => $p->user->username,
                    'carrera' => $p->user->carrera->nombre,
                ],
                'category' => $p->category->nombre,
                'images' => $p->images->sortBy('orden')->map(function($img) use ($baseUrl) {
                    return $baseUrl . '/media/file?path=' . $img->imagen_url;
                }),
                'is_favorited' => $p->isFavoritedBy($userId),
            ];
        });

        return response()->json(['products' => $formatted], 200);
    }
}




