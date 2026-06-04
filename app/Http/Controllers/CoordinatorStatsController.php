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
        $userId = Auth::id();
        
        $totalEventos = Event::where('created_by', $userId)->count();
        $totalNoticias = News::where('created_by', $userId)->count();
        
        $vistasEventos = (int) Event::where('created_by', $userId)->sum('vistas');
        $vistasNoticias = (int) News::where('created_by', $userId)->sum('vistas');
        
        // Actividad reciente de TODOS los coordinadores
        $eventosActividad = Event::select('titulo', 'created_at')->orderBy('created_at', 'desc')->take(10)->get()->map(function($e) {
            return ['titulo' => $e->titulo, 'tipo' => 'evento', 'created_at' => $e->created_at];
        });
        
        $noticiasActividad = News::select('titulo', 'created_at')->orderBy('created_at', 'desc')->take(10)->get()->map(function($n) {
            return ['titulo' => $n->titulo, 'tipo' => 'noticia', 'created_at' => $n->created_at];
        });
        
        $actividadReciente = $eventosActividad->concat($noticiasActividad)
            ->sortByDesc('created_at')
            ->take(10)
            ->values()
            ->map(function($item) {
                return [
                    'titulo' => $item['titulo'],
                    'tipo' => $item['tipo']
                ];
            });

        // Publicaciones más vistas del coordinador (mezcla de eventos y noticias)
        $eventosVistas = Event::where('created_by', $userId)->select('titulo', 'vistas')->orderBy('vistas', 'desc')->take(5)->get();
        $noticiasVistas = News::where('created_by', $userId)->select('titulo', 'vistas')->orderBy('vistas', 'desc')->take(5)->get();
        
        $eventosTop = $eventosVistas->concat($noticiasVistas)
            ->sortByDesc('vistas')
            ->take(5)
            ->values()
            ->map(function($item) {
                return [
                    'titulo' => $item->titulo
                ];
            });

        return response()->json([
            'total_eventos' => $totalEventos,
            'total_noticias' => $totalNoticias,
            'vistas_eventos' => $vistasEventos,
            'vistas_noticias' => $vistasNoticias,
            'actividad_reciente' => $actividadReciente,
            'eventos_top' => $eventosTop
        ]);
    }
}




