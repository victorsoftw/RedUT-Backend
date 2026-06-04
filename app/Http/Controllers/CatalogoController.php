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

    /**
     * Obtener opciones de estado sentimental (ENUM — no viene de tabla)
     * El campo user_profile.estado_sentimental es un ENUM directo en la BD
     */
    public function getSentimentalStatuses()
    {
        $statuses = [
            ['value' => 'solter@',          'label' => 'Solter@'],
            ['value' => 'en_relacion',       'label' => 'En relación'],
            ['value' => 'casad@',            'label' => 'Casad@'],
            ['value' => 'divorciad@',        'label' => 'Divorciad@'],
            ['value' => 'viud@',             'label' => 'Viud@'],
            ['value' => 'es_complicado',     'label' => 'Es complicado'],
            ['value' => 'prefiero_no_decir', 'label' => 'Prefiero no decir'],
        ];

        return response()->json($statuses, 200);
    }
}




