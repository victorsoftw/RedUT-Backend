<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SuperAdminMaintenanceController extends Controller
{
    public function generateBackup(Request $request)
    {
        // Placeholder for DB backup logic
        return response()->json(['success' => true, 'message' => 'Respaldo generado con éxito. (Placeholder)']);
    }

    public function getBackups(Request $request)
    {
        // Placeholder
        return response()->json(['success' => true, 'data' => []]);
    }

    public function toggleMaintenance(Request $request)
    {
        $request->validate(['active' => 'required|boolean']);
        if ($request->active) {
            Artisan::call('down', ['--secret' => 'superadmin123']);
            return response()->json(['success' => true, 'message' => 'Modo mantenimiento activado']);
        } else {
            Artisan::call('up');
            return response()->json(['success' => true, 'message' => 'Modo mantenimiento desactivado']);
        }
    }

    public function clearCache(Request $request)
    {
        Artisan::call('optimize:clear');
        return response()->json(['success' => true, 'message' => 'Caché limpiada correctamente']);
    }
}
