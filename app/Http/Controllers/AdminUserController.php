<?php
// app/Http/Controllers/AdminUserController.php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserSetting;
use App\Models\UserActivity;
use App\Models\UserSecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;

class AdminUserController extends Controller
{
    /**
     * Obtener todos los usuarios con filtros avanzados
     */
    public function index(Request $request)
    {
        try {
            $query = User::with(['carrera', 'rol', 'universidad', 'direccionAcademica', 'profile'])
                ->where('rol_id', 4); // Solo estudiantes
            
            // ========== FILTROS AVANZADOS ==========
            
            // Búsqueda por múltiples campos
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                      ->orWhere('apellidos', 'like', "%{$search}%")
                      ->orWhere('username', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('matricula', 'like', "%{$search}%")
                      ->orWhereHas('carrera', function($q) use ($search) {
                          $q->where('nombre', 'like', "%{$search}%");
                      });
                });
            }
            
            // Filtros individuales - rol_id fijo a 4 (estudiantes)
            // No se permite cambiar el rol por parámetro para proteger integridad
            
            if ($request->has('estado') && $request->estado) {
                $query->where('estado', $request->estado);
            }
            
            if ($request->has('carrera_id') && $request->carrera_id) {
                $query->where('carrera_id', $request->carrera_id);
            }
            
            if ($request->has('universidad_id') && $request->universidad_id) {
                $query->where('universidad_id', $request->universidad_id);
            }
            
            if ($request->has('direccion_academica_id') && $request->direccion_academica_id) {
                $query->where('direccion_academica_id', $request->direccion_academica_id);
            }
            
            // Filtro por fecha
            if ($request->has('date_from') && $request->date_from) {
                $query->where('created_at', '>=', $request->date_from);
            }
            
            if ($request->has('date_to') && $request->date_to) {
                $query->where('created_at', '<=', $request->date_to . ' 23:59:59');
            }
            
            // Filtro por verificación de email
            if ($request->has('email_verified') && $request->email_verified !== '') {
                if ($request->email_verified) {
                    $query->whereNotNull('email_verified_at');
                } else {
                    $query->whereNull('email_verified_at');
                }
            }
            
            // ========== ORDENAMIENTO ==========
            $sortField = $request->get('sort_field', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            
            $allowedSortFields = ['nombre', 'username', 'email', 'estado', 'created_at', 'last_seen'];
            if (in_array($sortField, $allowedSortFields)) {
                $query->orderBy($sortField, $sortOrder);
            }
            
            // ========== PAGINACIÓN ==========
            $perPage = $request->get('per_page', 15);
            $users = $query->paginate($perPage);
            
            // Estadísticas de los resultados filtrados
            $stats = [
                'total' => $users->total(),
                'active' => $query->clone()->where('estado', 'activo')->count(),
                'inactive' => $query->clone()->where('estado', 'inactivo')->count(),
                'verified' => $query->clone()->whereNotNull('email_verified_at')->count(),
            ];
            
            return response()->json([
                'success' => true,
                'data' => $users,
                'stats' => $stats
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar usuarios',
                'error' => $this->safeError($e)
            ], 500);
        }
    }

    /**
     * Obtener usuario específico con toda su información
     */
    public function show($id)
    {
        try {
            $user = User::with([
                'carrera', 
                'rol', 
                'universidad', 
                'direccionAcademica', 
                'profile',
                'settings',
                'posts' => function($query) {
                    $query->orderBy('created_at', 'desc')->limit(5);
                },
                'comments' => function($query) {
                    $query->orderBy('created_at', 'desc')->limit(5);
                },
                'reportsSent' => function($query) {
                    $query->orderBy('created_at', 'desc')->limit(5);
                },
                'reportsReceived' => function($query) {
                    $query->orderBy('created_at', 'desc')->limit(5);
                },
                'followers',
                'following'
            ])->findOrFail($id);
            
            // Actividad reciente del usuario
            $recentActivity = UserActivity::where('user_id', $id)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
                
            // Logs de seguridad del usuario
            $securityLogs = UserSecurityLog::where('user_id', $id)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $user,
                    'recent_activity' => $recentActivity,
                    'security_logs' => $securityLogs
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }
    }

    /**
     * Actualizar usuario
     */
    public function update(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);
            if ($denied = $this->denyIfProtected($request, $user)) {
                return $denied;
            }
            
            $validated = $request->validate([
                'nombre' => 'sometimes|string|max:255',
                'apellidos' => 'sometimes|nullable|string|max:255',
                'username' => ['sometimes', 'string', 'max:255', Rule::unique('users')->ignore($user->id)],
                'email' => ['sometimes', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
                'rol_id' => 'sometimes|exists:roles,id',
                'estado' => 'sometimes|in:activo,inactivo,egresado,baja',
                'carrera_id' => 'sometimes|exists:carreras,id',
                'universidad_id' => 'sometimes|exists:universidades,id',
                'direccion_academica_id' => 'sometimes|exists:direcciones_academicas,id',
                'anio_ingreso' => 'sometimes|nullable|integer|min:2000|max:' . (date('Y') + 1),
                'matricula' => ['sometimes', 'nullable', 'string', Rule::unique('users')->ignore($user->id)],
            ]);
            
            if (array_key_exists('rol_id', $validated)
                && (int) $validated['rol_id'] !== (int) $user->rol_id
                && (int) $request->user()->rol_id !== 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo un superadministrador puede cambiar el rol de una cuenta.',
                ], 403);
            }

            $user->update($validated);
            
            // Registrar actividad
            UserActivity::create([
                'user_id' => $request->user()->id,
                'tipo' => 'user_updated',
                'descripcion' => "Actualizó información del usuario {$user->username}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Usuario actualizado correctamente',
                'data' => $user->load(['carrera', 'rol', 'universidad', 'direccionAcademica'])
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar usuario',
                'error' => $this->safeError($e)
            ], 500);
        }
    }

    /**
     * Eliminar usuario → pasa a la papelera (estado 'baja').
     * El modelo User no usa SoftDeletes (la columna deleted_at se usa para la
     * desactivación voluntaria de 4 meses), así que la papelera se maneja con el estado:
     * no puede iniciar sesión y no aparece para los estudiantes. Se puede restaurar.
     */
    public function destroy(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);
            if ($denied = $this->denyIfProtected($request, $user)) {
                return $denied;
            }
            
            // No permitir eliminar superadmins
            if ($user->rol_id === 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar un superadministrador'
                ], 403);
            }
            
            $user->estado = 'baja';
            $user->save();
            $user->tokens()->delete(); // cerrar sus sesiones
            
            // Registrar actividad
            UserActivity::create([
                'user_id' => $request->user()->id,
                'tipo' => 'user_deleted',
                'descripcion' => "Eliminó al usuario {$user->username}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Usuario eliminado correctamente'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar usuario'
            ], 500);
        }
    }

    /**
     * Restaurar usuario eliminado
     */
    public function restore(Request $request, $id)
    {
        try {
            $user = User::where('estado', 'baja')->findOrFail($id);
            if ($denied = $this->denyIfProtected($request, $user)) {
                return $denied;
            }
            $user->estado = 'activo';
            $user->save();
            
            // Registrar actividad
            UserActivity::create([
                'user_id' => $request->user()->id,
                'tipo' => 'user_restored',
                'descripcion' => "Restauró al usuario {$user->username}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Usuario restaurado correctamente',
                'data' => $user
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al restaurar usuario'
            ], 500);
        }
    }

    /**
     * Cambiar contraseña de usuario
     */
    public function changePassword(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);
            if ($denied = $this->denyIfProtected($request, $user)) {
                return $denied;
            }
            
            $request->validate([
                'password' => 'required|string|min:8|confirmed',
            ]);
            
            $user->update([
                'password' => Hash::make($request->password),
            ]);
            
            // Registrar actividad
            UserActivity::create([
                'user_id' => $request->user()->id,
                'tipo' => 'user_password_changed',
                'descripcion' => "Cambió la contraseña del usuario {$user->username}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Contraseña actualizada correctamente'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cambiar contraseña'
            ], 500);
        }
    }

    /**
     * Activar/Desactivar usuario
     */
    public function toggleStatus(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);
            if ($denied = $this->denyIfProtected($request, $user)) {
                return $denied;
            }
            
            $nuevoEstado = $user->estado === 'activo' ? 'inactivo' : 'activo';
            $user->update(['estado' => $nuevoEstado]);
            
            $action = $nuevoEstado === 'activo' ? 'activó' : 'desactivó';
            
            // Registrar actividad
            UserActivity::create([
                'user_id' => $request->user()->id,
                'tipo' => 'user_status_changed',
                'descripcion' => "{$action} al usuario {$user->username}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => "Usuario {$nuevoEstado} correctamente",
                'data' => [
                    'estado' => $nuevoEstado
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cambiar estado del usuario'
            ], 500);
        }
    }

    /**
     * Forzar verificación de email
     */
    public function verifyEmail(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);
            if ($denied = $this->denyIfProtected($request, $user)) {
                return $denied;
            }
            
            $user->update([
                'email_verified_at' => now()
            ]);
            
            // Registrar actividad
            UserActivity::create([
                'user_id' => $request->user()->id,
                'tipo' => 'user_email_verified',
                'descripcion' => "Forzó verificación de email del usuario {$user->username}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Email verificado correctamente'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar email'
            ], 500);
        }
    }

    /**
     * Obtener usuarios eliminados
     */
    public function trashed(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            
            // Papelera = usuarios dados de baja por un administrador
            $users = User::where('estado', 'baja')
                ->with(['carrera', 'rol'])
                ->orderBy('updated_at', 'desc')
                ->paginate($perPage);
            
            return response()->json([
                'success' => true,
                'data' => $users
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar usuarios eliminados'
            ], 500);
        }
    }

    /**
     * Eliminar usuario permanentemente
     */
    public function forceDelete(Request $request, $id)
    {
        // C4: Solo admins RedUT y superadmins pueden eliminar permanentemente
        if (Gate::denies('delete-user-permanent')) {
            return response()->json([
                'success' => false,
                'message' => 'Tu tipo de cuenta no tiene permiso para eliminar usuarios permanentemente.'
            ], 403);
        }

        try {
            $user = User::findOrFail($id);
            if ($denied = $this->denyIfProtected($request, $user)) {
                return $denied;
            }
            
            // No permitir eliminar superadmins
            if ($user->rol_id === 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar permanentemente un superadministrador'
                ], 403);
            }
            
            $username = $user->username;
            $user->forceDelete();
            
            // Registrar actividad
            UserActivity::create([
                'user_id' => $request->user()->id,
                'tipo' => 'user_permanently_deleted',
                'descripcion' => "Eliminó permanentemente al usuario {$username}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Usuario eliminado permanentemente'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar usuario permanentemente'
            ], 500);
        }
    }

    /**
     * Las cuentas de administradores y superadministradores solo las puede
     * gestionar un superadministrador. Evita que un admin se dé más permisos,
     * o edite/borre/cambie la contraseña de otro admin.
     */
    private function denyIfProtected(Request $request, User $target)
    {
        if ((int) $request->user()->rol_id !== 1 && in_array((int) $target->rol_id, [1, 2], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Solo un superadministrador puede gestionar cuentas de administradores.',
            ], 403);
        }

        return null;
    }
}
