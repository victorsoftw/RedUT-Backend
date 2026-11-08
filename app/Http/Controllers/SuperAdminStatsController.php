<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Post;
use App\Models\Comment;
use App\Models\Report;
use App\Models\UserSanction;
use App\Models\Carrera;
use App\Models\DireccionAcademica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Módulo 5 Superadmin: Estadísticas Avanzadas
 * RF-339 a RF-347
 */
class SuperAdminStatsController extends Controller
{
    /**
     * Retorna todas las estadísticas avanzadas en una sola llamada.
     * El frontend puede filtrar por periodo.
     */
    public function advancedStats(Request $request)
    {
        try {
            $months = (int) $request->get('months', 12);
            $startDate = Carbon::now()->subMonths($months)->startOfMonth();

            // ==============================================================
            // RF-339: Crecimiento de usuarios por mes/año
            // ==============================================================
            $userGrowth = User::where('created_at', '>=', $startDate)
                ->select(
                    DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                    DB::raw('count(*) as new_users')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            // ==============================================================
            // RF-340: Tasa de retención (usuarios activos / usuarios totales)
            // ==============================================================
            $totalUsers  = User::where('rol_id', 4)->count(); // solo estudiantes
            $activeUsers = User::where('rol_id', 4)->where('estado', 'activo')->count();
            $retentionRate = $totalUsers > 0 ? round(($activeUsers / $totalUsers) * 100, 2) : 0;

            // ==============================================================
            // RF-341: Tasa de graduación (usuarios que cambiaron a egresado / total)
            // ==============================================================
            $graduatedUsers = User::where('rol_id', 4)->where('estado', 'egresado')->count();
            $graduationRate = $totalUsers > 0 ? round(($graduatedUsers / $totalUsers) * 100, 2) : 0;

            // ==============================================================
            // RF-342: Distribución de publicaciones por carrera
            // ==============================================================
            $postsByCareer = Post::join('users', 'posts.user_id', '=', 'users.id')
                ->join('carreras', 'users.carrera_id', '=', 'carreras.id')
                ->select('carreras.nombre as carrera', DB::raw('count(posts.id) as total_posts'))
                ->groupBy('carreras.nombre')
                ->orderBy('total_posts', 'desc')
                ->get();

            // ==============================================================
            // RF-343: Distribución de publicaciones por dirección académica
            // ==============================================================
            $postsByDireccion = Post::join('users', 'posts.user_id', '=', 'users.id')
                ->join('direcciones_academicas', 'users.direccion_academica_id', '=', 'direcciones_academicas.id')
                ->select('direcciones_academicas.nombre as direccion', DB::raw('count(posts.id) as total_posts'))
                ->groupBy('direcciones_academicas.nombre')
                ->orderBy('total_posts', 'desc')
                ->get();

            // ==============================================================
            // RF-344: Carreras más activas en la plataforma
            // (combinando publicaciones + comentarios + usuarios)
            // ==============================================================
            $activeCarreers = User::where('rol_id', 4)
                ->join('carreras', 'users.carrera_id', '=', 'carreras.id')
                ->select(
                    'carreras.id',
                    'carreras.nombre as carrera',
                    DB::raw('count(distinct users.id) as total_usuarios'),
                    DB::raw('(SELECT count(*) FROM posts WHERE posts.user_id IN (SELECT id FROM users WHERE carrera_id = carreras.id)) as total_posts'),
                    DB::raw('(SELECT count(*) FROM comments WHERE comments.user_id IN (SELECT id FROM users WHERE carrera_id = carreras.id)) as total_comentarios')
                )
                ->groupBy('carreras.id', 'carreras.nombre')
                ->orderBy('total_posts', 'desc')
                ->get();

            // ==============================================================
            // RF-345: Horarios pico de actividad (horas del día)
            // ==============================================================
            $peakHours = Post::select(
                    DB::raw('HOUR(created_at) as hour'),
                    DB::raw('count(*) as total')
                )
                ->where('created_at', '>=', Carbon::now()->subDays(30))
                ->groupBy('hour')
                ->orderBy('hour')
                ->get()
                ->keyBy('hour');

            // Rellenar horas faltantes con 0
            $hourlyActivity = [];
            for ($h = 0; $h < 24; $h++) {
                $hourlyActivity[] = [
                    'hour'  => $h,
                    'total' => $peakHours->has($h) ? $peakHours[$h]->total : 0,
                ];
            }

            // ==============================================================
            // RF-346: Días de la semana con más actividad
            // ==============================================================
            $weekdayActivity = Post::select(
                    DB::raw('DAYOFWEEK(created_at) as day_of_week'),
                    DB::raw('count(*) as total')
                )
                ->where('created_at', '>=', Carbon::now()->subDays(90))
                ->groupBy('day_of_week')
                ->orderBy('day_of_week')
                ->get();

            // Mapear número a nombre del día
            $dayNames = [1 => 'Domingo', 2 => 'Lunes', 3 => 'Martes', 4 => 'Miércoles', 5 => 'Jueves', 6 => 'Viernes', 7 => 'Sábado'];
            $weekday  = $weekdayActivity->map(fn($d) => [
                'day'   => $dayNames[$d->day_of_week] ?? 'Desconocido',
                'total' => $d->total,
            ]);

            // ==============================================================
            // RF-347: Análisis de crecimiento proyectado
            // ==============================================================
            $last3Months = User::where('rol_id', 4)
                ->where('created_at', '>=', Carbon::now()->subMonths(3))
                ->count();

            $prev3Months = User::where('rol_id', 4)
                ->whereBetween('created_at', [Carbon::now()->subMonths(6), Carbon::now()->subMonths(3)])
                ->count();

            $growthRate = $prev3Months > 0
                ? round((($last3Months - $prev3Months) / $prev3Months) * 100, 2)
                : ($last3Months > 0 ? 100 : 0);

            $projectedNextQuarter = (int) ($last3Months * (1 + ($growthRate / 100)));

            return response()->json([
                'success' => true,
                'data'    => [
                    'period_months'   => $months,
                    'user_growth'     => $userGrowth,
                    'retention' => [
                        'total_users'      => $totalUsers,
                        'active_users'     => $activeUsers,
                        'graduated_users'  => $graduatedUsers,
                        'retention_rate'   => $retentionRate,
                        'graduation_rate'  => $graduationRate,
                    ],
                    'posts_by_career'     => $postsByCareer,
                    'posts_by_direccion'  => $postsByDireccion,
                    'active_careers'      => $activeCarreers,
                    'peak_hours'          => $hourlyActivity,
                    'weekday_activity'    => $weekday,
                    'growth_projection'   => [
                        'last_quarter_users' => $last3Months,
                        'prev_quarter_users' => $prev3Months,
                        'growth_rate_pct'    => $growthRate,
                        'projected_next_q'   => $projectedNextQuarter,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas avanzadas.',
                'error'   => $this->safeError($e),
            ], 500);
        }
    }
}




