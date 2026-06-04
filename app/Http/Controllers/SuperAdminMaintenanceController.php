<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Módulo 3 Superadmin: Respaldos y Mantenimiento
 * RF-328 a RF-332
 */
class SuperAdminMaintenanceController extends Controller
{
    /**
     * RF-328 / RF-329: Ver uso de almacenamiento del servidor por tipo de archivo
     */
    public function storageInfo(Request $request)
    {
        try {
            $diskTotal = disk_total_space('/');
            $diskFree  = disk_free_space('/');
            $diskUsed  = $diskTotal - $diskFree;

            // Uso por tipo de archivo en storage/app/public
            $storagePath = storage_path('app/public');
            $fileGroups  = [
                'images' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'],
                'pdfs'   => ['pdf'],
                'videos' => ['mp4', 'avi', 'mov', 'webm'],
                'others' => [],
            ];

            $usage = [];
            foreach ($fileGroups as $group => $extensions) {
                $usage[$group] = ['count' => 0, 'size_bytes' => 0];
            }

            if (File::exists($storagePath)) {
                $files = File::allFiles($storagePath);
                foreach ($files as $file) {
                    $ext   = strtolower($file->getExtension());
                    $size  = $file->getSize();
                    $found = false;
                    foreach ($fileGroups as $group => $extensions) {
                        if (!empty($extensions) && in_array($ext, $extensions)) {
                            $usage[$group]['count']++;
                            $usage[$group]['size_bytes'] += $size;
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $usage['others']['count']++;
                        $usage['others']['size_bytes'] += $size;
                    }
                }
            }

            // Tamaño del log del sistema
            $logPath  = storage_path('logs/laravel.log');
            $logSize  = File::exists($logPath) ? File::size($logPath) : 0;

            return response()->json([
                'success' => true,
                'data'    => [
                    'disk' => [
                        'total_bytes'   => $diskTotal,
                        'used_bytes'    => $diskUsed,
                        'free_bytes'    => $diskFree,
                        'used_pct'      => round(($diskUsed / $diskTotal) * 100, 2),
                    ],
                    'storage_by_type' => $usage,
                    'log_size_bytes'  => $logSize,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener información de almacenamiento.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * RF-330 / RF-331 / RF-332: Activar / Desactivar modo mantenimiento con mensaje personalizado
     */
    public function toggleMaintenance(Request $request)
    {
        $request->validate([
            'active'  => 'required|boolean',
            'message' => 'nullable|string|max:500',
        ]);

        $active = $request->boolean('active');

        if ($active) {
            $secret  = 'superadmin-bypass-' . bin2hex(random_bytes(8));
            $message = $request->get('message', 'El sistema está en mantenimiento. Por favor vuelve más tarde.');

            Artisan::call('down', [
                '--secret'  => $secret,
                '--render'  => 'errors::503',
                '--retry'   => '60',
                '--refresh' => '60',
            ]);

            // Guardar mensaje personalizado y secret en .env o cache
            file_put_contents(storage_path('maintenance_info.json'), json_encode([
                'message'    => $message,
                'secret'     => $secret,
                'enabled_at' => now()->toIso8601String(),
                'enabled_by' => auth()->id(),
            ]));

            ActivityLog::log('mantenimiento_activado', "Modo mantenimiento activado: {$message}", auth()->id());

            return response()->json([
                'success' => true,
                'message' => 'Modo mantenimiento activado.',
                'secret'  => $secret,
            ]);
        } else {
            Artisan::call('up');

            if (File::exists(storage_path('maintenance_info.json'))) {
                File::delete(storage_path('maintenance_info.json'));
            }

            ActivityLog::log('mantenimiento_desactivado', 'Modo mantenimiento desactivado', auth()->id());

            return response()->json([
                'success' => true,
                'message' => 'Sistema restaurado. Modo mantenimiento desactivado.',
            ]);
        }
    }

    /**
     * Verificar si el sistema está en mantenimiento y obtener info
     */
    public function maintenanceStatus()
    {
        $infoPath = storage_path('maintenance_info.json');
        $isDown   = File::exists(storage_path('framework/down'));

        $info = null;
        if (File::exists($infoPath)) {
            $info = json_decode(File::get($infoPath), true);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'maintenance_mode' => $isDown,
                'info'             => $info,
            ],
        ]);
    }

    /**
     * Limpiar cachés del sistema
     */
    public function clearCache(Request $request)
    {
        try {
            Artisan::call('optimize:clear');
            ActivityLog::log('cache_limpiada', 'Caché del sistema limpiada', auth()->id());

            return response()->json([
                'success' => true,
                'message' => 'Caché limpiada correctamente.',
                'output'  => Artisan::output(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al limpiar caché.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}




