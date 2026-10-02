<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use App\Models\UserSanction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

/**
 * Módulo 2 Superadmin: Gestión de Administradores
 * RF-317 a RF-327
 */
class SuperAdminAdminController extends Controller
{
    /**
     * RF-317: Ver lista de todos los administradores
     * RF-318: Buscar administrador por nombre o email
     */
    public function index(Request $request)
    {
        $query = User::where('rol_id', 2) // 2 = Admin
            ->with(['carrera']);

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('apellidos', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->has('estado') && $request->estado) {
            $query->where('estado', $request->estado);
        }

        // Filtro por tipo_admin (redut / universidad)
        if ($request->has('tipo_admin') && $request->tipo_admin) {
            $query->where('tipo_admin', $request->tipo_admin);
        }

        $admins = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json(['success' => true, 'data' => $admins]);
    }

    /**
     * RF-319: Crear nuevo usuario administrador
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'      => 'required|string|max:255',
            'apellidos'   => 'nullable|string|max:255',
            'email'       => 'required|email|unique:users,email',
            'username'    => 'sometimes|string|max:255|unique:users,username',
            'password'    => 'required|string|min:8|confirmed',
            'tipo_admin'  => 'nullable|in:redut,universidad',
        ]);

        // Generar username si no se proporcionó
        if (empty($validated['username'])) {
            $base = strtolower(preg_replace('/\s+/', '', $validated['nombre']));
            $username = $base;
            $i = 1;
            while (User::where('username', $username)->exists()) {
                $username = $base . $i++;
            }
            $validated['username'] = $username;
        }

        $validated['password']          = Hash::make($validated['password']);
        $validated['rol_id']            = 2;  // Admin (fijo, no se puede crear otro superadmin)
        $validated['estado']            = 'activo';
        $validated['email_verified_at'] = now();
        $validated['tipo_admin']        = $validated['tipo_admin'] ?? 'redut';

        // Campos requeridos por el schema de users que no aplican para admins
        $validated['carrera_id']   = 1;          // Valor dummy - admins no tienen carrera real
        $validated['nivel_actual'] = 'Ingeniería'; // Valor por defecto requerido por ENUM

        $admin = User::create($validated);

        ActivityLog::log(
            'admin_creado',
            "Administrador #{$admin->id} ({$admin->email}) creado por superadmin",
            auth()->id(),
            'User',
            $admin->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Administrador creado exitosamente.',
            'data'    => $admin,
        ], 201);
    }

    /**
     * RF-320: Editar información de administrador (nombre, email)
     */
    public function update(Request $request, $id)
    {
        // Proteger contra auto-modificación de rol
        if (auth()->id() == $id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes editar tu propio perfil desde este módulo.',
            ], 403);
        }

        $admin = User::where('rol_id', 2)->findOrFail($id);

        $validated = $request->validate([
            'nombre'     => 'sometimes|string|max:255',
            'apellidos'  => 'sometimes|string|max:255',
            'email'      => 'sometimes|email|unique:users,email,' . $id,
            'username'   => 'sometimes|string|max:255|unique:users,username,' . $id,
            'tipo_admin' => 'sometimes|nullable|in:redut,universidad',
        ]);

        $admin->update($validated);

        ActivityLog::log(
            'admin_actualizado',
            "Administrador #{$admin->id} actualizado",
            auth()->id(),
            'User',
            $admin->id
        );

        return response()->json(['success' => true, 'data' => $admin]);
    }

    /**
     * Cambiar contraseña del administrador
     */
    public function changePassword(Request $request, $id)
    {
        $admin = User::where('rol_id', 2)->findOrFail($id);

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $admin->update(['password' => Hash::make($request->password)]);

        // Revocar tokens
        $admin->tokens()->delete();

        ActivityLog::log(
            'admin_password_cambiado',
            "Contraseña de administrador #{$admin->id} cambiada por superadmin",
            auth()->id(),
            'User',
            $admin->id
        );

        return response()->json(['success' => true, 'message' => 'Contraseña actualizada y sesiones cerradas.']);
    }

    /**
     * RF-323 / RF-324: Desactivar / Reactivar cuenta de administrador
     */
    public function toggleStatus(Request $request, $id)
    {
        $admin     = User::where('rol_id', 2)->findOrFail($id);
        $newStatus = $admin->estado === 'activo' ? 'inactivo' : 'activo';

        $admin->update(['estado' => $newStatus]);

        if ($newStatus === 'inactivo') {
            $admin->tokens()->delete();
        }

        $accion = $newStatus === 'activo' ? 'admin_reactivado' : 'admin_desactivado';
        ActivityLog::log($accion, "Administrador #{$admin->id} {$newStatus}", auth()->id(), 'User', $admin->id);

        return response()->json([
            'success' => true,
            'message' => "Administrador {$newStatus} exitosamente.",
            'estado'  => $newStatus,
        ]);
    }

    /**
     * RF-321: Ver sesiones activas de todos los administradores
     */
    public function allSessions()
    {
        $admins = User::where('rol_id', 2)
            ->with(['tokens' => function ($q) {
                $q->select('id', 'tokenable_id', 'name', 'last_used_at', 'created_at')->orderBy('last_used_at', 'desc');
            }])
            ->get(['id', 'nombre', 'email', 'estado']);

        return response()->json(['success' => true, 'data' => $admins]);
    }

    /**
     * RF-322: Cerrar sesión remota de cualquier administrador
     */
    public function revokeSession($id)
    {
        $admin = User::where('rol_id', 2)->findOrFail($id);
        $admin->tokens()->delete();

        ActivityLog::log(
            'sesion_admin_cerrada',
            "Sesiones de administrador #{$admin->id} cerradas remotamente",
            auth()->id(),
            'User',
            $admin->id
        );

        return response()->json(['success' => true, 'message' => 'Sesiones del administrador cerradas exitosamente.']);
    }

    /**
     * RF-325: Ver estadísticas de acciones de un administrador
     */
    public function stats($id)
    {
        $admin = User::where('rol_id', 2)->findOrFail($id);

        $acciones = DB::table('activity_logs')
            ->where('user_id', $id)
            ->select('tipo', DB::raw('count(*) as total'))
            ->groupBy('tipo')
            ->get();

        $totalAcciones   = ActivityLog::where('user_id', $id)->count();
        $acccionesHoy    = ActivityLog::where('user_id', $id)->whereDate('created_at', today())->count();
        $accionesSemana  = ActivityLog::where('user_id', $id)->where('created_at', '>=', now()->startOfWeek())->count();

        return response()->json([
            'success' => true,
            'data'    => [
                'admin'           => $admin->only(['id', 'nombre', 'email', 'estado', 'created_at']),
                'total_acciones'  => $totalAcciones,
                'acciones_hoy'    => $acccionesHoy,
                'acciones_semana' => $accionesSemana,
                'por_tipo'        => $acciones,
            ],
        ]);
    }

    /**
     * RF-326: Ver log de acciones de un administrador
     */
    public function activityLog(Request $request, $id)
    {
        $admin = User::where('rol_id', 2)->findOrFail($id);

        $query = ActivityLog::where('user_id', $id);

        if ($request->has('tipo')) {
            $query->where('tipo', $request->tipo);
        }
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => [
                'admin' => $admin->only(['id', 'nombre', 'email']),
                'logs'  => $logs,
            ],
        ]);
    }

    /**
     * RF-327: Ver log de acciones de todos los administradores
     */
    public function allActivityLogs(Request $request)
    {
        $adminIds = User::where('rol_id', 2)->pluck('id');

        $query = ActivityLog::with(['user:id,nombre,email'])
            ->whereIn('user_id', $adminIds);

        if ($request->has('tipo')) {
            $query->where('tipo', $request->tipo);
        }
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json(['success' => true, 'data' => $logs]);
    }
}




