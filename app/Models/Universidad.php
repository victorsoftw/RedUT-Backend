<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Universidad extends Model
{
    protected $table = 'universidades';
    protected $fillable = [
        'nombre',
        'nombre_corto',
        'dominio',
        'codigo',
        'patron_matricula',
        'longitud_prefijo',
        'registro_abierto',
        'anio_en_correo',
        'ejemplo_correo',
    ];

    protected $casts = [
        'registro_abierto' => 'boolean',
        'anio_en_correo' => 'boolean',
    ];

    /**
     * Nombre corto por id (UTC, UTNay…) para mostrar junto al autor de
     * publicaciones y mensajes. Se consulta una sola vez por petición.
     */
    public static function nombreCortoDe(?int $id): string
    {
        static $mapa = null;
        $mapa ??= static::pluck('nombre_corto', 'id')->all();
        return $mapa[$id ?: 1] ?? 'UTC';
    }
}
