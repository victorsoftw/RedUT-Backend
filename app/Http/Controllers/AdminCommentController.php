<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class AdminCommentController extends Controller
{
    /**
     * RF-243: Ver lista de comentarios recientes
     * RF-244: Buscar comentario específico
     * RF-247: Ver historial de comentarios eliminados
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 20);
        $search = $request->get('search');
        $status = $request->get('status'); // eliminados, activos, todos

        $query = Comment::with([
            'user:id,nombre,apellidos,username,email,foto,matricula',
            'post:id,texto'
        ])->withCount(['likes', 'replies']);

        if ($status === 'eliminados') {
            $query->onlyTrashed();
        } elseif ($status === 'todos') {
            $query->withTrashed();
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('contenido', 'like', "%{$search}%")
                  ->orWhere('id', $search)
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nombre', 'like', "%{$search}%")
                         ->orWhere('apellidos', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%");
                  });
            });
        }

        $comments = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $comments
        ]);
    }

    /**
     * RF-245: Ver detalle completo de un comentario
     */
    public function show($id)
    {
        $comment = Comment::withTrashed()->with([
            'user', 
            'user.profile',
            'post',
            'post.user'
        ])
        ->withCount(['likes', 'replies'])
        ->find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comentario no encontrado'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $comment
        ]);
    }

    /**
     * Restaurar comentario
     */
    public function restore($id)
    {
        $comment = Comment::withTrashed()->find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comentario no encontrado'], 404);
        }

        $comment->restore();

        return response()->json([
            'success' => true,
            'message' => 'Comentario restaurado exitosamente'
        ]);
    }

    /**
     * RF-246: Eliminar comentario inapropiado
     */
    public function destroy($id, Request $request)
    {
        $comment = Comment::withTrashed()->find($id);

        if (!$comment) {
            return response()->json(['success' => false, 'message' => 'Comentario no encontrado'], 404);
        }

        $force = $request->get('force', false);

        if ($force) {
            $comment->forceDelete();
            $message = 'Comentario eliminado permanentemente';
        } else {
            $comment->delete(); // Soft delete
            $message = 'Comentario eliminado (papelera)';
        }

        return response()->json([
            'success' => true,
            'message' => $message
        ]);
    }
}




