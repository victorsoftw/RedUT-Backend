<?php
// app/Http/Controllers/AdminController.php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Post;
use App\Models\Comment;
use App\Models\Report;
use App\Models\Carrera;
use App\Models\UserActivity;
use App\Models\UserSecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminController extends Controller
{
    /**
     * Obtener estadísticas completas del dashboard
     */
    public function dashboardStats(Request $request)
    {
        try {
            // Periodo para estadísticas (últimos 30 días por defecto)
            $days = $request->get('days', 30);
            $startDate = Carbon::now()->subDays($days);
            
            // ========== ESTADÍSTICAS PRINCIPALES ==========
            $totalUsers = User::count();
            $activeUsers = User::where('estado', 'activo')->count();
            $newUsersToday = User::whereDate('created_at', today())->count();
            $newUsersThisWeek = User::where('created_at', '>=', Carbon::now()->startOfWeek())->count();
            
            $totalPosts = Post::count();
            $totalComments = Comment::count();
            $pendingReports = Report::where('estado', 'pendiente')->count();
            
            // ========== ESTADÍSTICAS DETALLADAS ==========
            
            // Usuarios por estado
            $usersByStatus = User::select('estado', DB::raw('count(*) as count'))
                ->groupBy('estado')
                ->get()
                ->pluck('count', 'estado');
                
            // Usuarios por rol
            $usersByRole = User::join('roles', 'users.rol_id', '=', 'roles.id')
                ->select('roles.nombre as rol', DB::raw('count(*) as count'))
                ->groupBy('roles.nombre')
                ->get();
                
            // Crecimiento de usuarios (últimos 30 días)
            $userGrowth = User::where('created_at', '>=', $startDate)
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')
                ->orderBy('date')
                ->get();
                
            // Posts por día (últimos 15 días)
            $postsLast15Days = Post::where('created_at', '>=', Carbon::now()->subDays(15))
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')
                ->orderBy('date')
                ->get();
                
            // Actividad reciente (últimas 24 horas)
            $recentActivity = UserActivity::with('user')
                ->where('created_at', '>=', Carbon::now()->subDay())
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
                
            // Carreras con más usuarios (solo estudiantes)
            $topCareers = User::join('carreras', 'users.carrera_id', '=', 'carreras.id')
                ->where('users.rol_id', 4)
                ->select('carreras.nombre as carrera', DB::raw('count(*) as count'))
                ->groupBy('carreras.nombre')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->get();
                
            // Reportes por tipo
            $reportsByType = Report::select('tipo_reporte as tipo', DB::raw('count(*) as count'))
                ->groupBy('tipo_reporte')
                ->get();
                
            // Dispositivos más usados (omitido: columna device_type no existe en esta versión)
            $topDevices = [];

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => $days . ' días',
                    'stats' => [
                        'total_users' => $totalUsers,
                        'active_users' => $activeUsers,
                        'new_users_today' => $newUsersToday,
                        'new_users_this_week' => $newUsersThisWeek,
                        'total_posts' => $totalPosts,
                        'total_comments' => $totalComments,
                        'pending_reports' => $pendingReports,
                    ],
                    'charts' => [
                        'users_by_status' => $usersByStatus,
                        'users_by_role' => $usersByRole,
                        'user_growth' => $userGrowth,
                        'posts_last_15_days' => $postsLast15Days,
                        'reports_by_type' => $reportsByType,
                    ],
                    'top_lists' => [
                        'top_careers' => $topCareers,
                        'top_devices' => $topDevices,
                        // RF-296: Ver usuarios más activos (por publicaciones)
                        'top_active_users' => User::withCount('posts')->orderBy('posts_count', 'desc')->limit(5)->get(['id', 'username', 'nombre']),
                        // RF-297: Ver usuarios más reportados
                        'top_reported_users' => User::where('rol_id', 4)->withCount('reportsReceived')->orderBy('reports_received_count', 'desc')->limit(5)->get(['id', 'username', 'nombre']),
                        // RF-298: Ver publicaciones más populares
                        'top_popular_posts' => Post::withCount('likes')->orderBy('likes_count', 'desc')->limit(5)->get(['id', 'texto'])
                    ],
                    'recent_activity' => $recentActivity,
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar estadísticas del dashboard',
                'error' => $this->safeError($e)
            ], 500);
        }
    }

    /**
     * RF-300: Exportar estadísticas generales
     * Esta función devuelve un formato estructurado listo para ser transformado a PDF en el cliente (Vue)
     * o puede ser usado por dompdf si se instala en el backend.
     */
    public function exportPdfReport(Request $request)
    {
        try {
            $totalUsers = User::count();
            $totalPosts = Post::count();
            $totalComments = Comment::count();
            $totalReports = Report::count();
            
            $usersByCareer = User::join('carreras', 'users.carrera_id', '=', 'carreras.id')
                ->where('users.rol_id', 4)
                ->select('carreras.nombre as carrera', DB::raw('count(*) as count'))
                ->groupBy('carreras.nombre')
                ->orderBy('count', 'desc')
                ->get();
                
            $data = [
                'report_date' => now()->format('d/m/Y H:i'),
                'metrics' => [
                    'Total de Usuarios' => $totalUsers,
                    'Total de Publicaciones' => $totalPosts,
                    'Total de Comentarios' => $totalComments,
                    'Total de Reportes' => $totalReports,
                ],
                'users_by_career' => $usersByCareer
            ];
            
            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'Datos listos para exportación a PDF'
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error al generar reporte', 'error' => $this->safeError($e)], 500);
        }
    }

    /**
     * Obtener actividad reciente del sistema
     */
    public function systemActivity(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 20);
            $action = $request->get('action');
            $userId = $request->get('user_id');
            $dateFrom = $request->get('date_from');
            $dateTo = $request->get('date_to');
            
            $query = UserActivity::with(['user' => function($query) {
                $query->select('id', 'nombre', 'username', 'email');
            }]);

            if ($action) {
                $query->where('action', $action);
            }

            if ($userId) {
                $query->where('user_id', $userId);
            }

            if ($dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }

            if ($dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            }
            
            $activity = $query->orderBy('created_at', 'desc')->paginate($perPage);
            
            return response()->json([
                'success' => true,
                'data' => $activity
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar actividad del sistema'
            ], 500);
        }
    }

    /**
     * Obtener logs de seguridad
     */
    public function securityLogs(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 20);
            
            $logs = UserSecurityLog::with(['user' => function($query) {
                $query->select('id', 'nombre', 'username', 'email');
            }])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
            
            return response()->json([
                'success' => true,
                'data' => $logs
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar logs de seguridad'
            ], 500);
        }
    }

    /**
     * Obtener estadísticas en tiempo real
     */
    public function realTimeStats()
    {
        try {
            $onlineUsers = User::where('last_seen_at', '>=', Carbon::now()->subMinutes(5))->count();
            $postsLastHour = Post::where('created_at', '>=', Carbon::now()->subHour())->count();
            $commentsLastHour = Comment::where('created_at', '>=', Carbon::now()->subHour())->count();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'online_users' => $onlineUsers,
                    'posts_last_hour' => $postsLastHour,
                    'comments_last_hour' => $commentsLastHour,
                    'server_time' => now()->toDateTimeString(),
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar estadísticas en tiempo real'
            ], 500);
        }
    }

    /**
     * RF-305: Ver mi perfil de administrador
     */
    public function getProfile(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()
        ]);
    }

    /**
     * RF-306: Editar mi nombre y foto de perfil
     */
    public function updateProfile(Request $request)
    {
        $request->validate([
            'nombre' => 'sometimes|string|max:255',
            'apellidos' => 'sometimes|string|max:255',
            'foto' => 'sometimes|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $user = $request->user();

        if ($request->has('nombre')) $user->nombre = $request->nombre;
        if ($request->has('apellidos')) $user->apellidos = $request->apellidos;

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('profiles', config('filesystems.media_disk', 'public'));
            $user->foto = $path;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Perfil actualizado correctamente',
            'data' => $user
        ]);
    }
}




