<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceProduct;
use App\Models\MarketplaceQuestion;
use App\Models\MarketplaceReview;
use App\Events\UserGeneratedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MarketplaceInteractionController extends Controller
{
    /**
     * RF-137: Hacer pregunta pública
     */
    public function storeQuestion(Request $request, $productId)
    {
        $request->validate(['pregunta' => 'required|string|max:500']);

        $user = Auth::user();
        $product = MarketplaceProduct::findOrFail($productId);

        if ($product->user_id === $user->id) {
            return response()->json(['message' => 'No puedes preguntar en tu propia publicación'], 400);
        }

        $question = MarketplaceQuestion::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'pregunta' => $request->pregunta,
        ]);

        // Notificar al vendedor
        event(new UserGeneratedNotification(
            $product->user_id,
            'marketplace_question',
            $user->nombre . ' ha hecho una pregunta en tu producto: ' . $product->titulo,
            'marketplace_product',
            $product->id,
            ['username' => $user->username]
        ));

        return response()->json([
            'message' => 'Pregunta enviada',
            'question' => $question
        ], 201);
    }

    /**
     * RF-138: Vendedor responde pregunta
     */
    public function answerQuestion(Request $request, $questionId)
    {
        $request->validate(['respuesta' => 'required|string|max:1000']);

        $question = MarketplaceQuestion::with('product')->findOrFail($questionId);
        $user = Auth::user();

        // Validar que soy el vendedor
        if ($question->product->user_id !== $user->id) {
            return response()->json(['message' => 'Solo el vendedor puede responder'], 403);
        }

        $question->update([
            'respuesta' => $request->respuesta,
            'respondida_at' => now()
        ]);

        // Notificar al comprador potencial que hicieron la pregunta
        event(new UserGeneratedNotification(
            $question->user_id,
            'marketplace_answer',
            $user->nombre . ' ha respondido tu pregunta sobre: ' . $question->product->titulo,
            'marketplace_product',
            $question->product_id,
            ['username' => $user->username]
        ));

        return response()->json([
            'message' => 'Pregunta respondida',
            'question' => $question
        ]);
    }

    /**
     * RF-133 y RF-135: Calificar vendedor
     */
    public function storeReview(Request $request, $productId)
    {
        $request->validate([
            'calificacion' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string|max:500'
        ]);

        $user = Auth::user();
        $product = MarketplaceProduct::findOrFail($productId);

        if ($product->user_id === $user->id) {
            return response()->json(['message' => 'No puedes auto-calificarte'], 400);
        }

        // Ya calificó este producto?
        $existingReview = MarketplaceReview::where('product_id', $product->id)
            ->where('buyer_id', $user->id)
            ->first();

        if ($existingReview) {
            return response()->json(['message' => 'Ya has dejado una reseña para esta transacción'], 400);
        }

        $review = MarketplaceReview::create([
            'seller_id' => $product->user_id,
            'buyer_id' => $user->id,
            'product_id' => $product->id,
            'calificacion' => $request->calificacion,
            'comentario' => $request->comentario,
        ]);

        // Notificar al vendedor
        event(new UserGeneratedNotification(
            $product->user_id,
            'marketplace_review',
            $user->nombre . ' te ha calificado con ' . $request->calificacion . ' estrellas por: ' . $product->titulo,
            'user', // Porque es una calificacion personal combinada con producto
            $user->id,
            ['username' => $user->username, 'calificacion' => $request->calificacion]
        ));

        return response()->json([
            'message' => 'Calificación enviada',
            'review' => $review
        ], 201);
    }
}




