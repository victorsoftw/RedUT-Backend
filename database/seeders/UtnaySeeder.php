<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Universidad Tecnológica de Nayarit (UTNay) — correo: pa-320046@utnay.edu.mx
 *
 * Lo que se sabe del correo:
 *   - Las letras antes del guion son la carrera: PA = Alimentos (Procesos Alimentarios),
 *     TU = Turismo. Las demás carreras todavía no se conocen.
 *   - Los números NO dicen el año de ingreso.
 * Por eso, al registrarse, el estudiante de la UTNay elige su año de ingreso, y su
 * carrera cuando el prefijo todavía no está en $prefijos.
 *
 * Para agregar el prefijo de otra carrera: añadirlo en $prefijos (ej. 'ti' => 'utnay_itiid').
 * Los códigos llevan "utnay_" porque en `carreras` el código es único para todas las UTs.
 */
class UtnaySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('universidades')->updateOrInsert(
            ['codigo' => 'UTNAY'],
            [
                'nombre' => 'Universidad Tecnológica de Nayarit',
                'nombre_corto' => 'UTNay',
                'dominio' => 'utnay.edu.mx',
                // Letras de la carrera + guion + números (ej. pa-320046, tu-123456)
                'patron_matricula' => '/^[a-z]{2,5}-\d{4,8}$/i',
                'longitud_prefijo' => 2,
            ] + array_filter([
                'registro_abierto' => true,
                'anio_en_correo' => false,
                'ejemplo_correo' => 'pa-320046@utnay.edu.mx',
            ], fn($col) => \Illuminate\Support\Facades\Schema::hasColumn('universidades', $col), ARRAY_FILTER_USE_KEY)
        );

        $ut = DB::table('universidades')->where('codigo', 'UTNAY')->first();
        $niveles = DB::table('niveles_estudio')->pluck('id', 'nombre'); // tsu, ingenieria, licenciatura
        if (!$ut || !isset($niveles['tsu'], $niveles['ingenieria'], $niveles['licenciatura'])) return;

        // Por ahora una sola dirección académica para toda la UTNay
        // (se puede dividir cuando se conozcan sus divisiones).
        DB::table('direcciones_academicas')->updateOrInsert(
            ['universidad_id' => $ut->id, 'codigo' => 'UTNAY'],
            ['nombre' => 'UTNay']
        );
        $direccion = DB::table('direcciones_academicas')
            ->where('universidad_id', $ut->id)->where('codigo', 'UTNAY')->first();

        // Oferta educativa (14 programas). En la UTNay el programa lleva el nombre
        // de Ingeniería/Licenciatura desde el inicio; los primeros 2 años cuentan como TSU.
        $carreras = [
            ['utnay_ims',   'Ingeniería en Microelectrónica y Semiconductores', 'ingenieria'],
            ['utnay_ial',   'Ingeniería en Alimentos', 'ingenieria'],
            ['utnay_ia',    'TSU en Inteligencia Artificial', 'tsu'],
            ['utnay_imi',   'Ingeniería en Mantenimiento Industrial', 'ingenieria'],
            ['utnay_imt',   'Ingeniería en Mecatrónica', 'ingenieria'],
            ['utnay_lgdt',  'Licenciatura en Gestión y Desarrollo Turístico', 'licenciatura'],
            ['utnay_lad',   'Licenciatura en Administración', 'licenciatura'],
            ['utnay_lps',   'Licenciatura en Psicología', 'licenciatura'],
            ['utnay_itiid', 'Ingeniería en Tecnologías de la Información e Innovación Digital', 'ingenieria'],
            ['utnay_ic',    'Ingeniería Civil', 'ingenieria'],
            ['utnay_lnm',   'Licenciatura en Negocios y Mercadotecnia', 'licenciatura'],
            ['utnay_lsp',   'Licenciatura en Seguridad Pública', 'licenciatura'],
            ['utnay_ili',   'Ingeniería en Logística Internacional', 'ingenieria'],
            ['utnay_lgt',   'Licenciatura en Gastronomía', 'licenciatura'],
        ];

        foreach ($carreras as [$codigo, $nombre, $nivel]) {
            DB::table('carreras')->updateOrInsert(
                ['codigo' => $codigo],
                [
                    'nombre' => $nombre,
                    'nivel_estudio_id' => $niveles[$nivel],
                    'direccion_academica_id' => $direccion->id,
                ]
            );
        }

        // Prefijo del correo → carrera (solo los confirmados)
        $prefijos = [
            'pa' => 'utnay_ial',   // Procesos Alimentarios → Ingeniería en Alimentos
            'tu' => 'utnay_lgdt',  // Turismo → Lic. en Gestión y Desarrollo Turístico
        ];

        foreach ($prefijos as $prefijo => $codigoCarrera) {
            $carrera = DB::table('carreras')->where('codigo', $codigoCarrera)->first();
            if ($carrera) {
                DB::table('carrera_prefijos_matricula')->updateOrInsert(
                    ['universidad_id' => $ut->id, 'prefijo' => $prefijo],
                    ['carrera_id' => $carrera->id]
                );
            }
        }

        // Limpieza de una versión anterior de este seeder (solo si nadie la usa)
        $viejas = DB::table('carreras')->whereIn('codigo', ['utnay_procesos', 'utnay_ing_bioalimentarias'])->pluck('id');
        foreach ($viejas as $id) {
            if (!DB::table('users')->where('carrera_id', $id)->exists()) {
                DB::table('carrera_prefijos_matricula')->where('carrera_id', $id)->delete();
                DB::table('carreras')->where('id', $id)->delete();
            }
        }
        $dirVieja = DB::table('direcciones_academicas')->where('universidad_id', $ut->id)->where('codigo', 'UTNAY-PA')->first();
        if ($dirVieja
            && !DB::table('carreras')->where('direccion_academica_id', $dirVieja->id)->exists()
            && !DB::table('users')->where('direccion_academica_id', $dirVieja->id)->exists()) {
            DB::table('direcciones_academicas')->where('id', $dirVieja->id)->delete();
        }
    }
}
