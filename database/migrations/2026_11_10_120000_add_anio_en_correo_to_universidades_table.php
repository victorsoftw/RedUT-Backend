<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * anio_en_correo = true  → el correo trae el año de ingreso (UTC: al05-023-0323).
 * anio_en_correo = false → no lo trae (UTNay: pa-320046); el estudiante lo elige
 *                          al registrarse, y también su carrera si el prefijo no se conoce.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('universidades', function (Blueprint $table) {
            if (!Schema::hasColumn('universidades', 'anio_en_correo')) {
                $table->boolean('anio_en_correo')->default(true)->after('registro_abierto');
            }
        });
    }

    public function down(): void
    {
        Schema::table('universidades', function (Blueprint $table) {
            if (Schema::hasColumn('universidades', 'anio_en_correo')) {
                $table->dropColumn('anio_en_correo');
            }
        });
    }
};
