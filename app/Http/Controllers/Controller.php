<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Registra el error en el log y devuelve su detalle solo en modo debug.
     * En producción las respuestas no deben mostrar consultas SQL, rutas de
     * archivos ni nombres de tablas.
     */
    protected function safeError(\Throwable $e): ?string
    {
        report($e);

        return config('app.debug') ? $e->getMessage() : null;
    }
}
