<?php

namespace App\Http\Controllers;

use App\Models\UserSanction;
use App\Models\SanctionAppeal;
use App\Models\User;
use App\Events\UserGeneratedNotification;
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
        $tipo = $request->get('tipo');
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
            $estado = filter_var($activa, FILTER_VALIDATE_BOOLEAN) ? 'activa' : 'revocada';
            $query->where('estado', $estado);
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
            $sanction = UserSanction::create([
                'user_id' => $user->id,
                'sanctioned_by' => $admin->id,
                'tipo' => 'advertencia',
                'razon' => $request->razon,
                'fecha_inicio' => now(),
                'estado' => 'cumplida'
            ]);

            event(new UserGeneratedNotification(
                $user->id,
                'security_alert',
                '⚠️ ADVERTENCIA OFICIAL: ' . $request->mensaje,
                'sanction',
                $sanction->id,
                ['razon' => $request->razon, 'issued_by' => $admin->username]
            ));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Advertencia enviada y registrada exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al enviar advertencia', 'error' => $this->safeError($e)], 500);
        }
    }

    /**
     * RF-280: Suspensión temporal (máximo 30 días).
     * La suspensión permanente ha sido eliminada — no está permitida en RedUT.
     */
    public function suspend(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'razon'   => 'required|string',
            'tipo'    => 'required|in:suspension_temporal',
            'dias'    => 'required|integer|min:1|max:30',
        ]);

        $admin = $request->user();
        $user = User::find($request->user_id);

        if ($user->rol_id === 1) {
            return response()->json(['success' => false, 'message' => 'No se puede suspender a un superadministrador'], 403);
        }

        DB::beginTransaction();
        try {
            // Desactivar sanciones anteriores
            UserSanction::where('user_id', $user->id)->where('estado', 'activa')->update([
                'estado' => 'revocada',
                'revoked_by' => $admin->id,
                'revoked_at' => now()
            ]);

            $fechaFin = now()->addDays($request->dias);

            $sanction = UserSanction::create([
                'user_id'       => $user->id,
                'sanctioned_by' => $admin->id,
                'tipo'          => 'suspension_temporal',
                'razon'         => $request->razon,
                'fecha_inicio'  => now(),
                'fecha_fin'     => $fechaFin,
                'estado'        => 'activa'
            ]);

            $user->estado = 'suspendido';
            $user->save();

            // Revocar tokens para desloguear al usuario
            $user->tokens()->delete();

            // Notificar al usuario suspendido
            event(new UserGeneratedNotification(
                $user->id,
                'security_alert',
                '🚫 Tu cuenta ha sido suspendida temporalmente por ' . $request->dias . ' día(s). Motivo: ' . $request->razon,
                'sanction',
                $sanction->id,
                ['dias' => $request->dias, 'fecha_fin' => $fechaFin->toDateString(), 'issued_by' => $admin->username]
            ));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Usuario suspendido temporalmente por ' . $request->dias . ' día(s)',
                'data'    => $sanction
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al suspender usuario', 'error' => $this->safeError($e)], 500);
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
            UserSanction::where('user_id', $user->id)->where('estado', 'activa')->update([
                'estado'     => 'revocada',
                'revoked_by' => $admin->id,
                'revoked_at' => now()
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
            return response()->json(['success' => false, 'message' => 'Error al reactivar usuario', 'error' => $this->safeError($e)], 500);
        }
    }

    /**
     * GET /api/admin/sanctions/appeals
     * Administrador lista apelaciones (accesible para admins RedUT y UTC)
     */
    public function listAppeals(Request $request)
    {
        $status  = $request->get('status', 'pendiente'); // pendiente | aceptada | rechazada | all
        $perPage = $request->get('per_page', 20);

        $appeals = SanctionAppeal::with([
            'user:id,nombre,username,foto',
            'sanction:id,tipo,razon,fecha_fin,user_id',
            'reviewedBy:id,nombre,username',
        ])
        ->when($status !== 'all', fn ($q) => $q->where('status', $status))
        ->orderBy('created_at', 'desc')
        ->paginate($perPage);

        return response()->json(['success' => true, 'data' => $appeals]);
    }

    /**
     * POST /api/admin/sanctions/appeals/{id}/resolve
     * Administrador acepta o rechaza una apelación
     */
    public function resolveAppeal(Request $request, $id)
    {
        $request->validate([
            'status'        => 'required|in:aceptada,rechazada',
            'admin_comment' => 'nullable|string|max:500',
        ]);

        $admin  = $request->user();
        $appeal = SanctionAppeal::with(['sanction', 'sanction.user'])->findOrFail($id);

        if ($appeal->status !== 'pendiente') {
            return response()->json(['success' => false, 'message' => 'Esta apelación ya fue resuelta.'], 422);
        }

        DB::beginTransaction();
        try {
            $appeal->update([
                'status'        => $request->status,
                'admin_comment' => $request->admin_comment,
                'reviewed_by'   => $admin->id,
                'reviewed_at'   => now(),
            ]);

            $student = $appeal->sanction->user;

            if ($request->status === 'aceptada') {
                // Reactivar al usuario
                UserSanction::where('user_id', $student->id)->where('estado', 'activa')->update([
                    'estado'     => 'revocada',
                    'revoked_by' => $admin->id,
                    'revoked_at' => now(),
                ]);
                $student->estado = 'activo';
                $student->save();

                event(new UserGeneratedNotification(
                    $student->id,
                    'security_alert',
                    '✅ Tu apelación fue aceptada. Tu cuenta ha sido reactivada.' . ($request->admin_comment ? ' Nota: ' . $request->admin_comment : ''),
                    'sanction',
                    $appeal->sanction_id,
                    ['admin_comment' => $request->admin_comment, 'reviewed_by' => $admin->username]
                ));
            } else {
                event(new UserGeneratedNotification(
                    $student->id,
                    'security_alert',
                    '❌ Tu apelación fue rechazada.' . ($request->admin_comment ? ' Motivo: ' . $request->admin_comment : ''),
                    'sanction',
                    $appeal->sanction_id,
                    ['admin_comment' => $request->admin_comment, 'reviewed_by' => $admin->username]
                ));
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Apelación ' . ($request->status === 'aceptada' ? 'aceptada' : 'rechazada') . ' correctamente.',
                'appeal'  => $appeal->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al resolver la apelación', 'error' => $this->safeError($e)], 500);
        }
    }
}
