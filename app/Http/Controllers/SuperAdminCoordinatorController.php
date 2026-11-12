<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use App\Models\UserSanction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

/**
 * Módulo 1 Superadmin: Gestión de Coordinadores
 * RF-306 a RF-316
 */
class SuperAdminCoordinatorController extends Controller
{
    /**
     * RF-306: Ver lista de todos los coordinadores
     * RF-307: Buscar coordinador por nombre o email
     */
    public function index(Request $request)
    {
        $query = User::where('rol_id', 3) // 3 = Coordinador
            ->with(['carrera', 'universidad:id,nombre,nombre_corto', 'tokens' => function ($q) {
                $q->latest()->limit(1);
            }]);

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('apellidos', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->has('estado')) {
            $query->where('estado', $request->estado);
        }

        $coordinators = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $coordinators,
            // Para elegir de qué universidad es cada coordinador (sus noticias, eventos y MercadoUT
            // solo los ven los estudiantes de esa universidad)
            'universidades' => \App\Models\Universidad::orderBy('id')->get(['id', 'nombre', 'nombre_corto']),
        ]);
    }

    /**
     * RF-308: Crear nuevo usuario coordinador
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'     => 'required|string|max:255',
            'apellidos'  => 'nullable|string|max:255',
            'email'      => 'required|email|unique:users,email',
            'username'   => 'sometimes|string|max:255|unique:users,username',
            'password'   => 'required|string|min:8|confirmed',
            'carrera_id' => 'sometimes|nullable|exists:carreras,id',
            'universidad_id' => 'sometimes|nullable|exists:universidades,id',
        ]);

        $validated['universidad_id'] = $validated['universidad_id'] ?? 1; // UTC por defecto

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
        $validated['rol_id']            = 3; // Coordinador
        $validated['estado']            = 'activo';
        $validated['email_verified_at'] = now();

        // Campos requeridos por el schema que no aplican para coordinadores
        if (empty($validated['carrera_id'])) {
            $validated['carrera_id'] = 1; // Valor dummy
        }
        $validated['nivel_actual'] = 'Ingeniería';

        $coordinator = User::create($validated);

        ActivityLog::log(
            'coordinador_creado',
            "Coordinador #{$coordinator->id} ({$coordinator->email}) creado por superadmin",
            auth()->id(),
            'User',
            $coordinator->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Coordinador creado exitosamente.',
            'data'    => $coordinator,
        ], 201);
    }

    /**
     * RF-309: Editar información de coordinador (nombre, email)
     */
    public function update(Request $request, $id)
    {
        $coordinator = User::where('rol_id', 3)->findOrFail($id);

        $validated = $request->validate([
            'nombre'    => 'sometimes|string|max:255',
            'apellidos' => 'sometimes|string|max:255',
            'email'     => 'sometimes|email|unique:users,email,' . $id,
            'universidad_id' => 'sometimes|nullable|exists:universidades,id',
        ]);

        $coordinator->update($validated);

        ActivityLog::log(
            'coordinador_actualizado',
            "Coordinador #{$coordinator->id} actualizado",
            auth()->id(),
            'User',
            $coordinator->id
        );

        return response()->json(['success' => true, 'data' => $coordinator]);
    }

    /**
     * Cambiar contraseña del coordinador
     */
    public function changePassword(Request $request, $id)
    {
        $coordinator = User::where('rol_id', 3)->findOrFail($id);

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $coordinator->update(['password' => Hash::make($request->password)]);

        // Revocar todos los tokens activos del coordinador
        $coordinator->tokens()->delete();

        ActivityLog::log(
            'coordinador_password_cambiado',
            "Contraseña de coordinador #{$coordinator->id} cambiada por superadmin",
            auth()->id(),
            'User',
            $coordinator->id
        );

        return response()->json(['success' => true, 'message' => 'Contraseña actualizada y sesiones cerradas.']);
    }

    /**
     * RF-312 / RF-313: Desactivar / Reactivar cuenta de coordinador
     */
    public function toggleStatus(Request $request, $id)
    {
        $coordinator = User::where('rol_id', 3)->findOrFail($id);
        $newStatus   = $coordinator->estado === 'activo' ? 'inactivo' : 'activo';

        $coordinator->update(['estado' => $newStatus]);

        // Si se desactiva, cerrar todas sus sesiones
        if ($newStatus === 'inactivo') {
            $coordinator->tokens()->delete();
        }

        $accion = $newStatus === 'activo' ? 'coordinador_reactivado' : 'coordinador_desactivado';
        ActivityLog::log($accion, "Coordinador #{$coordinator->id} {$newStatus}", auth()->id(), 'User', $coordinator->id);

        return response()->json([
            'success' => true,
            'message' => "Coordinador {$newStatus} exitosamente.",
            'estado'  => $newStatus,
        ]);
    }

    /**
     * RF-310: Ver sesión activa de los coordinadores
     */
    public function sessions($id)
    {
        $coordinator = User::where('rol_id', 3)->findOrFail($id);

        $tokens = $coordinator->tokens()
            ->select('id', 'name', 'last_used_at', 'created_at', 'expires_at')
            ->orderBy('last_used_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'coordinator' => $coordinator->only(['id', 'nombre', 'email', 'estado']),
                'sessions'    => $tokens,
            ],
        ]);
    }

    /**
     * RF-311: Cerrar sesión remota de cualquier coordinador
     */
    public function revokeSession(Request $request, $id)
    {
        $coordinator = User::where('rol_id', 3)->findOrFail($id);
        $coordinator->tokens()->delete();

        ActivityLog::log(
            'sesion_coordinador_cerrada',
            "Sesiones de coordinador #{$coordinator->id} cerradas remotamente",
            auth()->id(),
            'User',
            $coordinator->id
        );

        return response()->json(['success' => true, 'message' => 'Sesiones del coordinador cerradas exitosamente.']);
    }

    /**
     * RF-314: Ver estadísticas de publicaciones de un coordinador
     */
    public function stats($id)
    {
        $coordinator = User::where('rol_id', 3)->with(['carrera'])->findOrFail($id);

        $eventCount  = DB::table('events')->where('user_id', $id)->count();
        $newsCount   = DB::table('news')->where('user_id', $id)->count();

        $topEvents = DB::table('events')
            ->where('user_id', $id)
            ->orderBy('views', 'desc')
            ->limit(5)
            ->get(['id', 'titulo', 'views', 'created_at']);

        $topNews = DB::table('news')
            ->where('user_id', $id)
            ->orderBy('views', 'desc')
            ->limit(5)
            ->get(['id', 'titulo', 'views', 'created_at']);

        return response()->json([
            'success' => true,
            'data'    => [
                'coordinator'  => $coordinator->only(['id', 'nombre', 'email', 'estado']),
                'total_events' => $eventCount,
                'total_news'   => $newsCount,
                'top_events'   => $topEvents,
                'top_news'     => $topNews,
            ],
        ]);
    }

    /**
     * RF-315: Ver log de acciones de un coordinador
     */
    public function activityLog(Request $request, $id)
    {
        $coordinator = User::where('rol_id', 3)->findOrFail($id);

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
                'coordinator' => $coordinator->only(['id', 'nombre', 'email']),
                'logs'        => $logs,
            ],
        ]);
    }

    /**
     * RF-316: Ver log de acciones de todos los coordinadores
     */
    public function allActivityLogs(Request $request)
    {
        $coordinatorIds = User::where('rol_id', 3)->pluck('id');

        $query = ActivityLog::with(['user:id,nombre,email'])
            ->whereIn('user_id', $coordinatorIds);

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




