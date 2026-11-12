<?php

namespace App\Exceptions;

/**
 * El correo es válido, pero no trae todos los datos (por ejemplo, en la UTNay
 * el correo no dice el año de ingreso). El estudiante debe elegirlos en el registro.
 */
class RegistroRequiereDatosException extends \Exception
{
    public function __construct(
        public array $requiere,      // ['anio_ingreso', 'carrera_id']
        public array $opciones,      // ['anios' => [...], 'carreras' => [...]]
        public array $parcial = [],  // datos ya detectados (universidad, carrera…)
    ) {
        $faltan = [];
        if (in_array('anio_ingreso', $requiere)) $faltan[] = 'tu año de ingreso';
        if (in_array('carrera_id', $requiere)) $faltan[] = 'tu carrera';
        parent::__construct('Selecciona ' . implode(' y ', $faltan) . ' para continuar.');
    }
}
