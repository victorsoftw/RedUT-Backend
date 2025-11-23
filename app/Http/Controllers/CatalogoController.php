<?php

namespace App\Http\Controllers;

use App\Models\SentimentalStatus;
use App\Models\ActividadExtracurricular;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{
    /**
     * Obtener todos los estados sentimentales disponibles
     */
    public function getSentimentalStatuses()
    {
        $statuses = SentimentalStatus::orderBy('status')->get();
        return response()->json($statuses, 200);
    }

    /**
     * Obtener todas las actividades extracurriculares disponibles
     */
    public function getExtracurricularActivities()
    {
        $activities = ActividadExtracurricular::orderBy('nombre')->get();
        return response()->json($activities, 200);
    }
}