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
                
            // Carreras con más usuarios
            $topCareers = User::join('carreras', 'users.carrera_id', '=', 'carreras.id')
                ->select('carreras.nombre as carrera', DB::raw('count(*) as count'))
                ->groupBy('carreras.nombre')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->get();
                
            // Reportes por tipo
            $reportsByType = Report::select('tipo', DB::raw('count(*) as count'))
                ->groupBy('tipo')
                ->get();
                
            // Dispositivos más usados
            $topDevices = User::select('device_type', DB::raw('count(*) as count'))
                ->whereNotNull('device_type')
                ->groupBy('device_type')
                ->orderBy('count', 'desc')
                ->limit(5)
                ->get();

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
                    ],
                    'recent_activity' => $recentActivity,
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar estadísticas del dashboard',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener actividad reciente del sistema
     */
    public function systemActivity(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 20);
            
            $activity = UserActivity::with(['user' => function($query) {
                $query->select('id', 'nombre', 'username', 'email');
            }])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
            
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
            $onlineUsers = User::where('last_seen', '>=', Carbon::now()->subMinutes(5))->count();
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
}