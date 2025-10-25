<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NivelEstudio extends Model
{
    // Model code here
    // Nombre explícito de la tabla (opcional si sigue la convención)
    protected $table = 'niveles_estudio';

    // Campos asignables en mass-assignment
    protected $fillable = [
        'nombre',
        'descripcion',
        'activo',
    ];

    // Conversión de tipos
    protected $casts = [
        'activo' => 'boolean',
    ];

    // Timestamps activados (true por defecto)
    public $timestamps = true;

    // Reglas simples reutilizables (por ejemplo para validación en controllers)
    public static $rules = [
        'nombre' => 'required|string|max:191',
        'descripcion' => 'nullable|string',
        'activo' => 'nullable|boolean',
    ];

    // Scope para obtener solo los registros activos
    public function scopeActive($query)
    {
        return $query->where('activo', true);
    }

    // Ejemplo de mutator/ accessor si necesita normalizar el nombre
    public function setNombreAttribute($value)
    {
        $this->attributes['nombre'] = trim($value);
    }

    public function getNombreAttribute($value)
    {
        return $value;
    }
}
