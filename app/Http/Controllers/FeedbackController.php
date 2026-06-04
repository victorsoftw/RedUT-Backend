<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Feedback;

class FeedbackController extends Controller
{
    /**
     * Guardar un mensaje de feedback del usuario
     */
    public function store(Request $request)
    {
        $request->validate([
            'tipo'    => 'required|in:sugerencia,queja,error,otro',
            'mensaje' => 'required|string|min:10|max:1000',
        ]);

        $feedback = Feedback::create([
            'user_id' => Auth::id(),
            'tipo'    => $request->tipo,
            'mensaje' => $request->mensaje,
        ]);

        return response()->json([
            'message'  => 'Feedback enviado correctamente',
            'feedback' => $feedback,
        ], 201);
    }

    /**
     * Listar todos los feedbacks (solo admin)
     */
    public function index()
    {
        $feedbacks = Feedback::with('user:id,nombre,username,email')
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        return response()->json($feedbacks);
    }

    /**
     * Eliminar un feedback (solo superadmin/admin)
     */
    public function destroy($id)
    {
        $feedback = Feedback::findOrFail($id);
        $feedback->delete();

        return response()->json(['message' => 'Feedback eliminado correctamente']);
    }
}




