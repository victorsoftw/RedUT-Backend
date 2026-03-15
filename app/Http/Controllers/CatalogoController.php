<?php

namespace App\Http\Controllers;

use App\Models\ActividadExtracurricular;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{

    /**
     * Obtener todas las actividades extracurriculares disponibles
     */
    public function getExtracurricularActivities()
    {
        $activities = ActividadExtracurricular::orderBy('nombre')->get();
        return response()->json($activities, 200);
    }
}