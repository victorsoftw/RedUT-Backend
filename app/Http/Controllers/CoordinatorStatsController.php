<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\News;
use Illuminate\Support\Facades\Auth;

class CoordinatorStatsController extends Controller
{
    public function index()
    {
        // RF-211 a RF-217
        $userId = Auth::id();
        
        $eventosCreados = Event::where('created_by', $userId)->count();
        $noticiasCreadas = News::where('created_by', $userId)->count();
        
        $vistasEventos = Event::where('created_by', $userId)->sum('vistas');
        $vistasNoticias = News::where('created_by', $userId)->sum('vistas');
        
        $eventosPopulares = Event::where('created_by', $userId)->orderBy('vistas', 'desc')->take(5)->get();
        $noticiasPopulares = News::where('created_by', $userId)->orderBy('vistas', 'desc')->take(5)->get();

        return response()->json([
            'totales' => [
                'eventos' => $eventosCreados,
                'noticias_anuncios' => $noticiasCreadas,
                'total_publicaciones' => $eventosCreados + $noticiasCreadas
            ],
            'vistas' => [
                'eventos' => $vistasEventos,
                'noticias_anuncios' => $vistasNoticias,
                'total_vistas' => $vistasEventos + $vistasNoticias
            ],
            'populares' => [
                'eventos' => $eventosPopulares,
                'noticias_anuncios' => $noticiasPopulares
            ]
        ]);
    }
}
