<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SuperAdminNotificationController extends Controller
{
    public function sendMassive(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'target_carrera_id' => 'nullable|exists:carreras,id',
            'target_direccion_id' => 'nullable|exists:direcciones_academicas,id'
        ]);

        // Placeholder for massive notification logic
        return response()->json(['success' => true, 'message' => 'Notificación masiva enviada.']);
    }
}
