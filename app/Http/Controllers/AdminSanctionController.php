<?php

namespace App\Http\Controllers;

use App\Models\UserSanction;
use App\Models\User;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminSanctionController extends Controller
{
    /**
     * RF-282, RF-283, RF-286, RF-287: Historial de sanciones y listas de usuarios suspendidos
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 20);
        $tipo = $request->get('tipo'); // advertencia, suspension_temporal, suspension_permanente
        $activa = $request->get('activa');
        $userId = $request->get('user_id');

        $query = UserSanction::with([
            'user:id,nombre,username,email',
            'sanctionedBy:id,nombre,username'
        ]);

        if ($tipo) {
            $query->where('tipo', $tipo);
        }

        if ($activa !== null) {
            $query->where('activa', filter_var($activa, FILTER_VALIDATE_BOOLEAN));
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $sanctions = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $sanctions
        ]);
    }

    /**
     * RF-278: Enviar advertencia por mensaje privado a un estudiante
     */
    public function warn(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'razon' => 'required|string',
            'mensaje' => 'required|string'
        ]);

        $admin = $request->user();
        $user = User::find($request->user_id);

        DB::beginTransaction();
        try {
            // 1. Crear registro de sanción
            $sanction = UserSanction::create([
                'user_id' => $user->id,
                'sanctioned_by' => $admin->id,
                'tipo' => 'advertencia',
                'razon' => $request->razon,
                'fecha_inicio' => now(),
                'activa' => false // Las advertencias no tienen duración activa
            ]);

            // 2. Enviar mensaje del sistema al usuario (Simulando mensaje de cuenta oficial)
            // Asumiendo que el admin tiene permiso de crear un registro de Message.
            Message::create([
                'conversation_id' => null, // O usar un ID de conversación del sistema si existe
                'sender_id' => $admin->id,
                'receiver_id' => $user->id,
                'contenido' => "⚠️ ADVERTENCIA OFICIAL: " . $request->mensaje,
                'leido' => false
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Advertencia enviada y registrada exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al enviar advertencia', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * RF-279: Suspender permanentemente
     * RF-280: Establecer duración personalizada (suspensión temporal)
     */
    public function suspend(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'razon' => 'required|string',
            'tipo' => 'required|in:suspension_temporal,suspension_permanente',
            'dias' => 'required_if:tipo,suspension_temporal|integer|min:1'
        ]);

        $admin = $request->user();
        $user = User::find($request->user_id);

        if ($user->rol_id === 1) {
            return response()->json(['success' => false, 'message' => 'No se puede suspender a un superadministrador'], 403);
        }

        DB::beginTransaction();
        try {
            // Desactivar sanciones anteriores
            UserSanction::where('user_id', $user->id)->where('activa', true)->update([
                'activa' => false,
                'reactivada_por' => $admin->id,
                'reactivada_at' => now()
            ]);

            $fechaFin = $request->tipo === 'suspension_temporal' ? now()->addDays($request->dias) : null;

            // Crear sanción
            $sanction = UserSanction::create([
                'user_id' => $user->id,
                'sanctioned_by' => $admin->id,
                'tipo' => $request->tipo,
                'razon' => $request->razon,
                'fecha_inicio' => now(),
                'fecha_fin' => $fechaFin,
                'activa' => true
            ]);

            // RF-284, RF-285: Se reflejan en el perfil del usuario a través del estado
            $user->estado = 'suspendido';
            $user->save();

            // Desloguear al usuario revocando tokens
            $user->tokens()->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Usuario suspendido exitosamente',
                'data' => $sanction
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al suspender usuario', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * RF-281: Reactivar cuenta suspendida (sin importar si es antes de tiempo)
     */
    public function reactivate(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $admin = $request->user();

        if ($user->estado !== 'suspendido') {
            return response()->json(['success' => false, 'message' => 'El usuario no está suspendido actualmente'], 400);
        }

        DB::beginTransaction();
        try {
            UserSanction::where('user_id', $user->id)->where('activa', true)->update([
                'activa' => false,
                'reactivada_por' => $admin->id,
                'reactivada_at' => now()
            ]);

            $user->estado = 'activo';
            $user->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Usuario reactivado exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al reactivar usuario', 'error' => $e->getMessage()], 500);
        }
    }
}
